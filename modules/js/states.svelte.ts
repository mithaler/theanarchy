import { createRawSnippet, mount, unmount } from "svelte";
import {
  ctx,
  performAction,
  type AnarchyBga,
  type Attack,
  type BoxSet,
  type PlayerBoxSet,
  type PlayerKey,
  type Side,
} from "./context.svelte";
import type { Game } from "./Game.svelte";
import {
  attackChoice,
  Hit,
  selectedDefenders,
  totalSelectedStr,
} from "./svelte/CastleWorkers.svelte";
import { state as pathCardState } from "./svelte/PathCardSelector.svelte";
import type { ConfirmFunc, Values } from "./svelte/ResourceChooser.svelte";
import { multiResourceChoice } from "./svelte/sections/utils.svelte";
import SingleResourceChooser from "./svelte/SingleResourceChooser.svelte";

export abstract class State<ArgType> {
  game: Game;
  bga: AnarchyBga;
  args!: ArgType;

  /* eslint-disable @typescript-eslint/no-unused-vars */
  onEnteringState(args: ArgType, isCurrentPlayerActive: boolean): void {}
  onLeavingState(args: ArgType, isCurrentPlayerActive: boolean): void {}
  onPlayerActivationChange(args: ArgType, isCurrentPlayerActive: boolean): void {}

  constructor(game: Game, bga: AnarchyBga) {
    this.game = game;
    this.bga = bga;
  }

  addDoneButton(isCurrentPlayerActive: boolean) {
    if (isCurrentPlayerActive) {
      this.bga.statusBar.addActionButton(_("Done"), () => performAction("actPass"));
    }
  }
}

interface ChoosePathCardArgs {
  choices: string[];
}

export class ChoosePathCards extends State<ChoosePathCardArgs> {
  onEnteringState(args: ChoosePathCardArgs): void {
    pathCardState.cards = args.choices;
  }

  onLeavingState(): void {
    pathCardState.cards = undefined;
  }
}

export interface CheckBoxesArgs {
  availableBoxes: PlayerBoxSet;
  availableWalls: { [key: number]: PlayerKey[] };
  canUndo: boolean;
}

function setDisabledState(btn: HTMLButtonElement | null, disabled: boolean) {
  if (btn) {
    if (disabled) {
      btn.classList.add("disabled");
      btn.disabled = true;
    } else {
      btn.classList.remove("disabled");
      btn.disabled = false;
    }
  }
}

export class CheckBoxes extends State<CheckBoxesArgs> {
  btnUpdater?: () => void;

  convertResources() {
    multiResourceChoice(
      ["food", "materials", "silver"],
      (values: Values) => values.values().reduce((prev, curr) => prev + curr, 0) === 2,
      async (values: Values, receive?: string) => {
        let pay1: string | null = null;
        let pay2: string | null = null;
        values.entries().forEach(([key, count]) => {
          if (count === 2) {
            pay1 = key;
            pay2 = key;
          } else if (count === 1) {
            if (pay1 === null) {
              pay1 = key;
            } else {
              pay2 = key;
            }
          }
        });
        return performAction("actConvertResources", { pay1, pay2, receive });
      },
      { descriptionmyturn: _("You may convert two resources into any other resource") },
      createRawSnippet((getValues: () => Values, confirm: () => ConfirmFunc) => ({
        render: () => `<div style="display: contents"></div>`,
        setup: (target: Element) => {
          const instance = mount(SingleResourceChooser, {
            target,
            props: {
              resourceTypes: ["food", "materials", "silver"],
              confirm: (choice: string) => confirm()(getValues(), choice),
              withArrow: true,
              disabled: () =>
                getValues()
                  .values()
                  .reduce((prev, curr) => prev + curr, 0) !== 2,
            },
          });
          return () => unmount(instance);
        },
      })),
    );
  }

  onEnteringState(args: CheckBoxesArgs, isCurrentPlayerActive: boolean) {
    const playerId = this.bga.players?.getCurrentPlayerId();
    if (!ctx.state.availableBoxes) {
      ctx.state.availableBoxes = args.availableBoxes[playerId];
    }
    if (!ctx.state.availableWalls) {
      ctx.state.availableWalls = args.availableWalls[playerId];
    }
    ctx.state.canUndo = args.canUndo;
    this.bga.statusBar.addActionButton(_("Convert Resources"), this.convertResources, {
      color: "secondary",
      id: "action-bar-convert-resources-button",
    });
    this.bga.statusBar.addActionButton(_("Undo"), () => performAction("actUndo"), {
      color: "secondary",
      id: "action-bar-undo-button",
      disabled: !ctx.state.canUndo,
    });

    // the buttons are not Svelte components, so we need an effect to make them reactive
    this.btnUpdater = $effect.root(() => {
      $effect(() => {
        setDisabledState(
          document.getElementById("action-bar-undo-button") as HTMLButtonElement,
          !ctx.state.canUndo,
        );
        const me = ctx.data!.players[playerId];
        setDisabledState(
          document.getElementById("action-bar-convert-resources-button") as HTMLButtonElement,
          me.food + me.materials + me.silver < 2,
        );
      });
    });
    this.addDoneButton(isCurrentPlayerActive);
  }

  onPlayerActivationChange(args: CheckBoxesArgs, isCurrentPlayerActive: boolean): void {
    if (!isCurrentPlayerActive) {
      ctx.state.availableBoxes = undefined;
      ctx.state.availableWalls = undefined;
    }
  }

  onLeavingState(): void {
    if (this.btnUpdater) {
      this.btnUpdater();
    }
  }
}

export class CheckBoxesLoop extends State<object> {
  onPlayerActivationChange(args: object, isCurrentPlayerActive: boolean) {
    if (!isCurrentPlayerActive && !this.bga.players.isCurrentPlayerSpectator()) {
      this.bga.statusBar.addActionButton(
        _("Resume"),
        () => {
          this.bga.actions.performAction("actUndoDone", null, {
            checkAction: false,
          });
        },
        { color: "secondary" },
      );
    }
  }
}

export interface StValentinesFestivalArgs {
  availableBoxes: { female?: number[]; male?: number[] };
}

export class StValentinesFestival extends State<StValentinesFestivalArgs> {
  onEnteringState(args: StValentinesFestivalArgs) {
    if (!ctx.state.availableBoxes) {
      ctx.state.availableBoxes = {
        "ST VALENTINES FESTIVAL": [
          ...(args.availableBoxes.female ?? []),
          ...(args.availableBoxes.male ?? []),
        ],
      };
    }
  }
}

export class KnightsTraining extends State<never> {
  onEnteringState(): void {
    // TODO make these look nice
    ["soldiers", "KNIGHTS"].forEach((choice) => {
      this.bga.statusBar.addActionButton(choice, () =>
        this.bga.actions.performAction("actMakeChoice", { choice }),
      );
    });
  }
}

interface SingleBoxStateArgs {
  availableBoxes: BoxSet;
}
class SingleBoxState extends State<SingleBoxStateArgs> {
  onEnteringState(args: SingleBoxStateArgs) {
    if (!ctx.state.availableBoxes) {
      ctx.state.availableBoxes = args.availableBoxes;
    }
  }
}

export class Brewhouse extends SingleBoxState {}
export class Lammas extends SingleBoxState {}

export interface MichaelmasArgs {
  // not actually by player; available number -> boxes
  availableBoxesByNum: { [key: number]: number[] };
}

export class Michaelmas extends State<MichaelmasArgs> {
  static setStateCtx(args: MichaelmasArgs) {
    /* eslint-disable svelte/prefer-svelte-reactivity */
    const boxes = Object.entries(args.availableBoxesByNum).reduce(
      (boxes, [_, numBoxes]) => boxes.union(new Set(numBoxes)),
      new Set<number>(),
    );
    ctx.state.availableBoxes = { MICHAELMAS: [...boxes] };
    ctx.state.availableBoxesByNum = args.availableBoxesByNum;
  }

  onEnteringState(args: MichaelmasArgs): void {
    Michaelmas.setStateCtx(args);
  }

  onLeavingState(): void {
    ctx.state.availableBoxesByNum = undefined;
  }
}

export class Muster extends State<null> {
  onEnteringState(args: null, isCurrentPlayerActive: boolean): void {
    this.addDoneButton(isCurrentPlayerActive);
    ctx.attackHandler = true;
  }

  onLeavingState(args: null, isCurrentPlayerActive: boolean): void {
    ctx.attackHandler = false;
  }
}

export class UseTactics extends State<null> {
  onEnteringState(args: null, isCurrentPlayerActive: boolean): void {
    this.addDoneButton(isCurrentPlayerActive);
    ctx.attackHandler = true;
  }

  onLeavingState(args: null, isCurrentPlayerActive: boolean): void {
    ctx.attackHandler = false;
  }
}

interface AllocateDefendersState {
  attack: Attack;
  needsChoice: Side[];
}

export class AllocateDefenders extends State<AllocateDefendersState> {
  doneUpdater?: () => void;

  onEnteringState(args: AllocateDefendersState, isCurrentPlayerActive: boolean): void {
    ctx.attackHandler = true;
    if (isCurrentPlayerActive) {
      if (args.needsChoice.length > 0) {
        attackChoice.needsChoice = args.needsChoice.reduce(
          (glom, choice) => ({
            ...glom,
            [choice]: args.attack.attacks![choice],
          }),
          {},
        ) as Record<Side, number>;

        this.bga.statusBar.addActionButton(
          _("Done"),
          () => {
            const choices = args.needsChoice.reduce(
              (glom, side) => ({
                ...glom,
                [side]: selectedDefenders[side]
                  .entries()
                  .reduce((defGlom, [def, hit]) => ({ ...defGlom, [def.id]: hit }), {}),
              }),
              {} as Record<Side, Record<number, Hit>>,
            );
            performAction("actChooseDefenders", {
              choices: JSON.stringify(choices),
            });
          },
          {
            color: "primary",
            id: "action-bar-done-button",
          },
        );

        // this is needed to update the action button defined above (outside the Svelte app)
        this.doneUpdater = $effect.root(() => {
          $effect(() => {
            const btn: HTMLButtonElement = document.getElementById(
              "action-bar-done-button",
            ) as HTMLButtonElement;

            if (btn) {
              const notDone = Object.entries(attackChoice.needsChoice!).some(
                ([side, needed]) => totalSelectedStr(selectedDefenders[side as Side]) < needed,
              );
              setDisabledState(btn, notDone);
            }
          });
        });
      } else {
        // The player has no choice: they must click a button to accept their fate
        // TODO: show which defenders will die somehow
        this.bga.statusBar.setTitle(_("${you} must resolve the attack"));
        this.bga.statusBar.addActionButton(_("Done"), () =>
          this.bga.actions.performAction("actChooseDefenders", {
            choices: "[]",
          }),
        );
      }
    }
  }

  onLeavingState(): void {
    // cancel the reactive Done button
    if (this.doneUpdater) {
      this.doneUpdater();
    }
    attackChoice.needsChoice = undefined;
    selectedDefenders.top.clear();
    selectedDefenders.left.clear();
    selectedDefenders.right.clear();
    selectedDefenders.bottom.clear();
    ctx.attackHandler = false;
  }
}
