import { mount, unmount, type Snippet } from "svelte";
import {
  ctx,
  getAvailableBoxes,
  getBga,
  getCheckedBoxes,
  type AnarchyBga,
  type AnarchyPlayer,
} from "../../context.svelte";
import ResourceChooser, {
  type ConfirmFunc,
  type Resource,
  type Values,
} from "../ResourceChooser.svelte";
import { CheckBoxes, Michaelmas } from "../../states.svelte";
import SingleResourceChooser from "../SingleResourceChooser.svelte";

export interface SectionProps {
  isMe: boolean;
  player: AnarchyPlayer;
  checkedBoxes: number[];
  availableBoxes: number[] | null;
}

export function sectionProps(isMe: boolean, player: AnarchyPlayer, section: string): SectionProps {
  return {
    isMe,
    player,
    checkedBoxes: getCheckedBoxes(player, section),
    availableBoxes: isMe ? getAvailableBoxes(section) : null,
  };
}

/**
 * The BGA's basic setClientState does not correctly leave private states.
 * Whenever I do it, it's always out of CheckBoxes, so do it correctly.
 */
export function setCheckBoxesClientState(
  name: string,
  args: object,
  lockOtherChoices: boolean = true,
) {
  const bga = getBga();
  const state = bga.states.getCurrentPlayerStateClass();
  if (state instanceof CheckBoxes) {
    state.onLeavingState();
  }
  bga.states.setClientState(name, args);

  // lock the checkboxes to be less confusing
  if (lockOtherChoices) {
    ctx.locked = true;
  }
}

/**
 * The BGA's basic restoreServerGameState does not correctly restore private states.
 * Whenever I do it, it's always into CheckBoxes, so do it correctly.
 */
export function restoreCheckBoxesPrivateState(bga: AnarchyBga) {
  bga.states.restoreServerGameState();
  const state = bga.states.getCurrentPlayerStateClass();
  if (state instanceof CheckBoxes) {
    state.onEnteringState(state.args, true);
  } else if (state instanceof Michaelmas) {
    // We have to hack the state back here.
    // I hate this.
    bga.statusBar.setTitle(_("${you} must fill in Michaelmas numbers"));
  }
  ctx.locked = false;
}

export function addCancelButton(bga: AnarchyBga, addlCleanup?: () => void) {
  bga.statusBar.addActionButton(
    _("Cancel"),
    () => {
      restoreCheckBoxesPrivateState(bga);
      if (addlCleanup) {
        addlCleanup();
      }
    },
    { color: "secondary" },
  );
}

function statusBarAddition(): HTMLElement {
  const statusBar = document.getElementById("maintitlebar_content")!;
  statusBar.insertAdjacentHTML("beforeend", '<div id="status-bar-addition"></div>');
  return document.getElementById("status-bar-addition")!;
}

export function basicChoice(
  question: string,
  resourceTypes: string[],
  finish: (choice: string) => void,
) {
  const bga = getBga();
  setCheckBoxesClientState("basicChoice", { descriptionmyturn: question });
  const addition = statusBarAddition();

  let chooser = {};
  async function restoreState() {
    await unmount(chooser, { outro: true });
    addition.remove();
    restoreCheckBoxesPrivateState(bga);
  }

  // wrap with state restoration
  const confirm = async (choice: string) => {
    await restoreState();
    finish(choice);
  };
  chooser = mount(SingleResourceChooser, {
    target: addition,
    props: { resourceTypes, confirm },
  });
  addCancelButton(bga, restoreState);
}

export async function multiResourceChoice(
  resourceTypes: Resource[],
  isMaxed: (values: Values) => boolean,
  finish: ConfirmFunc,
  stateDesc: object,
  confirmComponent?: Snippet<[Values, ConfirmFunc]>,
  limitByPlayerInventory?: boolean,
) {
  const bga = getBga();
  setCheckBoxesClientState("multiResourceChoice", stateDesc);
  const addition = statusBarAddition();

  let chooser = {};
  async function restoreState() {
    await unmount(chooser, { outro: true });
    addition.remove();
    restoreCheckBoxesPrivateState(bga);
  }

  // wrap with state restoration
  const confirm = async (values: Values, addlChoice?: string) => {
    await restoreState();
    await finish(values, addlChoice);
  };
  chooser = mount(ResourceChooser, {
    target: addition,
    props: {
      resourceTypes,
      isMaxed,
      confirm,
      player: ctx.data!.players[bga.players.getCurrentPlayerId()] as AnarchyPlayer,
      confirmComponent,
      limitByPlayerInventory,
    },
  });
  addCancelButton(bga, restoreState);
}

export function ids(length: number): number[] {
  return Array.from({ length }, (_, i) => i + 1);
}
