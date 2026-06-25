<?php

declare(strict_types=1);

require __DIR__ . '/CombatantType.php';
require __DIR__ . '/InvalidTurnException.php';
require __DIR__ . '/CombatantAlreadyAddedException.php';
require __DIR__ . '/Combatant.php';
require __DIR__ . '/BossCombatant.php';
require __DIR__ . '/Battle.php';

/** @var Combatant[] $registry */
$registry = [];

function prompt(string $message): string
{
    $input = readline($message);
    return $input === false ? '' : trim($input);
}

function clearScreen(): void
{
    echo "\033[2J\033[H";
}

function pause(): void
{
    readline("\nPress Enter to continue...");
}

while (true) {
    clearScreen();
    echo "⚔️  === TURNWARDEN === ⚔️\n";
    echo "1. Register Combatant\n";
    echo "2. Start Battle\n";
    echo "3. List Combatants\n";
    echo "4. Exit\n\n";

    $choice = prompt('Choose an option: ');
    clearScreen();

    switch ($choice) {
        case '1':
            $name = prompt('Name: ');
            if ($name === '') {
                echo "❌ Name cannot be empty.\n";
                break;
            }
            foreach ($registry as $c) {
                if ($c->name === $name) {
                    echo "❌ A combatant named '{$name}' already exists.\n";
                    break 2;
                }
            }
            $hpInput = prompt('Max HP: ');
            if (!ctype_digit($hpInput) || (int) $hpInput <= 0) {
                echo "❌ HP must be a positive number.\n";
                break;
            }
            $maxHp = (int) $hpInput;
            $speedInput = prompt('Speed: ');
            if (!ctype_digit($speedInput) || (int) $speedInput <= 0) {
                echo "❌ Speed must be a positive number.\n";
                break;
            }
            $speed = (int) $speedInput;
            echo "Type: 1=Player, 2=NPC, 3=Monster, 4=Boss\n";
            $typeChoice = prompt('Type: ');
            $type = match ($typeChoice) {
                '1' => CombatantType::Player,
                '2' => CombatantType::NPC,
                '3' => CombatantType::Monster,
                '4' => CombatantType::Boss,
                default => null,
            };
            if ($type === null) {
                echo "❌ Invalid type.\n";
                break;
            }
            $combatant = $type === CombatantType::Boss
                ? new BossCombatant($name, $maxHp, $maxHp, $speed, $type)
                : new Combatant($name, $maxHp, $maxHp, $speed, $type);
            $registry[] = $combatant;
            echo "✅ Registered {$combatant->getDisplayName()} (HP: {$maxHp}, Speed: {$speed})\n";
            pause();
            break;

        case '2':
            if (count($registry) < 2) {
                echo "❌ Need at least 2 registered combatants to start a battle.\n";
                pause();
                break;
            }
            $battleName = prompt('Battle name: ');
            echo "Available combatants:\n";
            foreach ($registry as $i => $c) {
                echo "  " . ($i + 1) . ". {$c->getDisplayName()} (HP: {$c->currentHp}/{$c->maxHp})\n";
            }
            $selections = prompt('Select combatants (comma-separated numbers): ');
            $indices = array_map(fn(string $s) => (int) trim($s) - 1, explode(',', $selections));
            $battle = new Battle($battleName);
            foreach ($indices as $idx) {
                if (!isset($registry[$idx])) {
                    continue;
                }
                $init = (int) prompt("Initiative for {$registry[$idx]->name}: ");
                try {
                    $battle->addCombatant($registry[$idx], $init);
                } catch (CombatantAlreadyAddedException $e) {
                    echo "❌ {$e->getMessage()}\n";
                }
            }
            if (count($battle->getCombatants()) < 2) {
                echo "❌ Need at least 2 combatants in a battle.\n";
                pause();
                break;
            }
            // Battle sub-menu
            while (!$battle->isEnded()) {
                clearScreen();
                echo "⚔️  === BATTLE: {$battle->name} (Round {$battle->getRoundNumber()}) === ⚔️\n";
                echo "Current turn: {$battle->getCurrentCombatant()->getDisplayName()}\n";
                echo "1. Next Turn\n";
                echo "2. Damage Combatant\n";
                echo "3. Heal Combatant\n";
                echo "4. Add Reinforcement\n";
                echo "5. Show Battle State\n";
                echo "6. End Battle\n";

                $bChoice = prompt('Choose an option: ');

                switch ($bChoice) {
                    case '1':
                        try {
                            $next = $battle->nextTurn();
                            echo "➡️  Next turn: {$next->getDisplayName()}\n";
                        } catch (InvalidTurnException $e) {
                            echo "❌ {$e->getMessage()}\n";
                        }
                        break;

                    case '2':
                        $entries = $battle->getCombatants();
                        foreach ($entries as $i => $entry) {
                            $status = $entry['combatant']->isAlive() ? "{$entry['combatant']->currentHp}/{$entry['combatant']->maxHp}" : '💀 DEAD';
                            echo "  " . ($i + 1) . ". {$entry['combatant']->getDisplayName()} ({$status})\n";
                        }
                        $target = (int) prompt('Target number: ') - 1;
                        if (!isset($entries[$target])) {
                            echo "❌ Invalid target.\n";
                            break;
                        }
                        $dmg = (int) prompt('Damage amount: ');
                        $entries[$target]['combatant']->takeDamage($dmg);
                        echo "💥 {$entries[$target]['combatant']->getDisplayName()} takes {$dmg} damage! (HP: {$entries[$target]['combatant']->currentHp}/{$entries[$target]['combatant']->maxHp})\n";
                        break;

                    case '3':
                        $entries = $battle->getCombatants();
                        $alive = [];
                        foreach ($entries as $i => $entry) {
                            if ($entry['combatant']->isAlive()) {
                                $alive[] = $entry;
                                echo "  " . count($alive) . ". {$entry['combatant']->getDisplayName()} ({$entry['combatant']->currentHp}/{$entry['combatant']->maxHp})\n";
                            }
                        }
                        $target = (int) prompt('Target number: ') - 1;
                        if (!isset($alive[$target])) {
                            echo "❌ Invalid target.\n";
                            break;
                        }
                        $amount = (int) prompt('Heal amount: ');
                        $alive[$target]['combatant']->heal($amount);
                        echo "💚 {$alive[$target]['combatant']->getDisplayName()} healed! (HP: {$alive[$target]['combatant']->currentHp}/{$alive[$target]['combatant']->maxHp})\n";
                        break;

                    case '4':
                        $inBattle = array_map(fn($e) => $e['combatant']->name, $battle->getCombatants());
                        $available = [];
                        foreach ($registry as $c) {
                            if (!in_array($c->name, $inBattle, true)) {
                                $available[] = $c;
                            }
                        }
                        if (empty($available)) {
                            echo "❌ No available reinforcements.\n";
                            pause();
                            break;
                        }
                        foreach ($available as $i => $c) {
                            echo "  " . ($i + 1) . ". {$c->getDisplayName()}\n";
                        }
                        $sel = (int) prompt('Select reinforcement: ') - 1;
                        if (!isset($available[$sel])) {
                            echo "❌ Invalid selection.\n";
                            pause();
                            break;
                        }
                        $init = (int) prompt("Initiative for {$available[$sel]->name}: ");
                        try {
                            $battle->addCombatant($available[$sel], $init);
                            echo "✅ {$available[$sel]->getDisplayName()} joins the battle!\n";
                        } catch (CombatantAlreadyAddedException $e) {
                            echo "❌ {$e->getMessage()}\n";
                        }
                        pause();
                        break;

                    case '5':
                        $entries = $battle->getCombatants();
                        $current = $battle->getCurrentCombatant();
                        echo "\n  # | Combatant                | HP         | Init\n";
                        echo "  --+--------------------------+------------+-----\n";
                        foreach ($entries as $i => $entry) {
                            $marker = $entry['combatant'] === $current ? '▶' : ' ';
                            $hp = $entry['combatant']->isAlive() ? "{$entry['combatant']->currentHp}/{$entry['combatant']->maxHp}" : '💀 DEAD';
                            $display = $entry['combatant']->getDisplayName();
                            $padded = $display . str_repeat(' ', max(0, 24 - mb_strwidth($display)));
                            $hpPadded = $hp . str_repeat(' ', max(0, 10 - mb_strwidth($hp)));
                            echo "  {$marker} " . ($i + 1) . " | {$padded} | {$hpPadded} | {$entry['initiative']}\n";
                        }
                        pause();
                        break;

                    case '6':
                        $battle->end();
                        echo "🏁 Battle ended! Duration: {$battle->getDuration()}\n";
                        pause();
                        break;

                    default:
                        echo "❌ Invalid option.\n";
                        break;
                }
            }
            break;

        case '3':
            if (empty($registry)) {
                echo "📋 No combatants registered yet.\n";
                pause();
                break;
            }
            echo "\n📋 Registered Combatants:\n";
            foreach ($registry as $i => $c) {
                echo "  " . ($i + 1) . ". {$c->getDisplayName()} | HP: {$c->currentHp}/{$c->maxHp} | Speed: {$c->speed}\n";
            }
            pause();
            break;

        case '4':
            echo "👋 Farewell, battle master!\n";
            exit(0);

        default:
            echo "❌ Invalid option.\n";
            break;
    }
}
