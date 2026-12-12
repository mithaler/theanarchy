<?php

declare(strict_types=1);

namespace Bga\Games\theanarchy\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;

use Bga\Games\theanarchy\Game;
use BGA\Games\theanarchy\StateConstants;

class InitialSetup extends GameState {
    function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: StateConstants::INITIAL_SETUP,
            type: StateType::GAME,
            transitions: [
                "newRound" => StateConstants::NEW_ROUND,
            ],
        );
    }

    public function getArgs(): array {
        return [];
    }

    public function onEnteringState() {
        $this->gamestate->changeActivePlayer($this->game->getNextPlayerTable()[0]);
        $this->gamestate->nextState("newRound");
    }
}
