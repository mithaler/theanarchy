<?php

namespace BGA\Games\theanarchy\States;

require_once __DIR__ . "/../Boxes/Sections.php";
require_once __DIR__ . "/../Constants.php";

use const BGA\Games\theanarchy\Boxes\SECTIONS;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\GameFramework\Actions\Types\StringParam;
use Bga\GameFramework\Actions\Types\IntParam;

use BGA\Games\theanarchy\Boxes\Reward;
use Bga\Games\theanarchy\Game;
use Bga\Games\theanarchy\StateConstants;

/**
 * The basic "checking boxes" state (private, coming from CheckBoxesLoop).
 * Other private states are for when the player has to make a choice based
 * on something they previously did (such as allocating domain cards).
 */
class CheckBoxes extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: StateConstants::CHECK_BOXES,
            type: StateType::PRIVATE,
            descriptionMyTurn: clienttranslate('${you} may check boxes'),
            transitions: [
                "knightstraining" => StateConstants::KNIGHTS_TRAINING,
                "stvalentinesfestival" => StateConstants::ST_VALENTINES_FESTIVAL,
                "brewhouse" => StateConstants::BREWHOUSE,
                "michaelmas" => StateConstants::MICHAELMAS,
                "lammas" => StateConstants::LAMMAS,
                "done" => StateConstants::CHECK_BOXES_DONE,
            ],
        );
    }

    function getArgs(int $playerId) {
        $boxes = $this->game->allCheckedBoxes($playerId);
        $availboxes = [
            $playerId => $this->game->getAvailableBoxes($playerId, $boxes),
        ];
        $walls = [$playerId => availableWalls($this->game, $playerId)];
        $lastReward = Reward::latestFromPlayer($playerId);

        return [
            "availableBoxes" => $availboxes,
            "availableWalls" => $walls,
            "canUndo" => $lastReward ? $lastReward->undoable : false,
        ];
    }

    function notifNewAvailable(int $currentPlayerId) {
        $newAllCheckedBoxes = $this->game->allCheckedBoxes($currentPlayerId);
        $this->game->notifyNewAvailable(
            $currentPlayerId,
            $this->game->getAvailableBoxes($currentPlayerId, $newAllCheckedBoxes),
        );
    }

    #[PossibleAction]
    function actCheckBox(
        int $currentPlayerId,
        // spaces prevent alphanum validation; don't ever put this directly in SQL!
        #[StringParam(name: "section")] string $section,
        #[IntParam(name: "boxId")] int $boxId,
        #[StringParam(name: "choice")] ?string $choice,
    ) {
        if (!\array_key_exists($section, SECTIONS)) {
            throw new UserException("Section $section does not exist");
        }

        $currBoxes = $this->game->allCheckedBoxes($currentPlayerId);
        $validBoxes = SECTIONS[$section]->validBoxes($this->game, $currentPlayerId, $currBoxes);
        if (!\in_array($boxId, $validBoxes)) {
            throw new UserException("Box not available");
        }

        // notify rewards
        $reward = SECTIONS[$section]->check($this->game, $currentPlayerId, $boxId, true, $choice);
        $reward->grant($this->game, $currentPlayerId);

        // do not do this if the player's state changed, private states do this themselves
        if ($this->game->gamestate->getCurrentState($currentPlayerId)->name === "CheckBoxes") {
            $this->notifNewAvailable($currentPlayerId);
        }
    }

    #[PossibleAction]
    function actUndo(int $currentPlayerId) {
        $lastReward = Reward::latestFromPlayer($currentPlayerId);
        if (!$lastReward->undoable) {
            throw new UserException("Your last checked box was not undoable");
        }
        $lastReward->undo($this->game, $currentPlayerId);

        // after that, check if undoing is still possible
        $newLastReward = Reward::latestFromPlayer($currentPlayerId);
        $this->game->notify->all("undo", clienttranslate('${player_name} undoes his last box'), [
            ...$this->game->playerNotifArgs($currentPlayerId),
            "canUndo" => $newLastReward->undoable,
        ]);
        $this->notifNewAvailable($currentPlayerId);
    }

    #[PossibleAction]
    function actPass(int $currentPlayerId) {
        $this->game->gamestate->nextPrivateState($currentPlayerId, "done");
    }

    #[PossibleAction]
    function actCreateDefender(
        int $currentPlayerId,
        #[StringParam(name: "type", enum: ["soldiers", "craftsmen", "knights"])] string $type,
        #[StringParam(name: "side", enum: ["top", "left", "right", "bottom"])] string $side,
    ) {
        $this->game->createDefender($currentPlayerId, $type, $side);
    }

    #[PossibleAction]
    function actConvertResources(
        int $currentPlayerId,
        #[StringParam(name: "pay1", enum: ["food", "materials", "silver"])] string $pay1,
        #[StringParam(name: "pay2", enum: ["food", "materials", "silver"])] string $pay2,
        #[StringParam(name: "receive", enum: ["food", "materials", "silver"])] string $receive,
    ) {
        $this->game->resources($pay1)->inc($currentPlayerId, -1);
        $this->game->resources($pay2)->inc($currentPlayerId, -1);
        $this->game->resources($receive)->inc($currentPlayerId, 1);
        $this->notify->all(
            "convertResources",
            clienttranslate('${player_name} converts ${costs} into ${rewards}'),
            [
                ...$this->game->playerNotifArgs($currentPlayerId),
                "costs" => implode(" ", [$pay1, $pay2]),
                "rewards" => $receive,
            ],
        );
    }

    function zombie() {
        $this->actPass($this->game->getCurrentPlayerId());
    }
}
