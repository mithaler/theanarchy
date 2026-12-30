import type { Fighter } from "./svelte/CastleWorkers.svelte";
import type { DisplayedCard } from "./svelte/DomainCardDisplay.svelte";

export type AnarchyBga = Bga<AnarchyPlayer, AnarchyData>;

export interface BoxSet {
  // section -> ids
  [key: string]: number[];
}

export interface PlayerBoxSet {
  // player ID -> section -> ids
  [key: number]: BoxSet;
}

export type Side = "top" | "left" | "right" | "bottom";

export interface Attack {
  id: number;
  face: "front" | "back";
  attacks?: Record<Side, number>;
}

export interface CastleDefender {
  id: number;
  type: Fighter;
  side: Side;
  exhausted: boolean;
}

export interface AnarchyPlayer extends Player {
  tent: number;

  // castle
  gate: number;
  moat: number;
  wallLeft: number;
  wallRight: number;
  wallBottom: number;
  wallTop: number;
  towerLeftTop: number;
  towerLeftBottom: number;
  towerRightTop: number;
  towerRightBottom: number;

  // pieces
  serfs: number;
  craftsmen: number;
  soldiers: number;
  patrons: number;
  knights: number;
  materials: number;
  silver: number;
  food: number;
  musterTokens: number;

  attackCards: Record<number, Attack>;
  domainCards: DisplayedCard[];
  defenders: CastleDefender[];
  pathCards: string[];
  checkedBoxes: BoxSet;
  michaelmasNumbers: Record<number, string>;
}

export type PlayerKey = keyof AnarchyPlayer;

export interface ScenarioCard {
  requiredStrength: number;
  a: number;
  b: number;
  c: number;
  d: number;
  e: number;
}

export interface AnarchyData extends Gamedatas<AnarchyPlayer> {
  round: number;
  plunder: Record<number, number>; // round -> id
  scenario: {
    mode: "classic" | "siege";
    difficulty: "easy" | "medium" | "hard";
    cards: Record<number, ScenarioCard>;
    castleAttackStrCost: number;
  };
}

export interface AnarchyState {
  availableBoxes?: BoxSet;
  availableWalls?: PlayerKey[];
  canUndo: boolean;

  // for Michaelmas only!
  availableBoxesByNum?: { [key: number]: number[] };
}

export interface AnarchyContext {
  data?: AnarchyData;
  bga?: AnarchyBga;
  state: AnarchyState;
  locked: boolean;
  attackHandler: boolean;
}

export const ctx: AnarchyContext = $state({
  locked: false,
  state: { canUndo: false },
  attackHandler: false,
});

/**
 * Wraps bga.actions.performAction, but sets the lock in the context around it,
 * so the UI can react by locking.
 */
export async function performAction(action: string, args?: object) {
  ctx.locked = true;
  try {
    return await ctx.bga!.actions.performAction(action, args);
  } finally {
    ctx.locked = false;
  }
}

export async function checkBox(section: string, boxId: number, choice?: string) {
  // zero out the player's available boxes while performing the action so it doesn't stutter
  // the notification coming back will update it with the new options, see notif_newAvailable
  const oldAvailBoxes = ctx.state.availableBoxes;
  ctx.state.availableBoxes = undefined;

  try {
    return await performAction("actCheckBox", { section, boxId, choice });
  } catch (e) {
    // on error, set them back so we don't leave the UI unusable
    ctx.state.availableBoxes = oldAvailBoxes;
    console.error("Error checking box", e);
  }
}

export interface BoxRewardArgs {
  player_id: number; // forced to be underscored by the framework
  boxSection: string;
  boxId: number;
  newAvailable: number[];
  canUndo: boolean | null; // null means, ignore this reward for deciding!
  rewards: string; // multiple rewards, string-separated
}

export interface PlayerCounterArgs {
  inc: number;
  value: number;
  name: PlayerKey;
  playerId: number;
}

export function getBga(): AnarchyBga {
  return ctx.bga!;
}

export function getPlayer(playerId: number | string): AnarchyPlayer {
  return ctx.data!.players[typeof playerId === "string" ? parseInt(playerId, 10) : playerId];
}

export function getCheckedBoxes(player: AnarchyPlayer, section: string): number[] {
  return player.checkedBoxes[section] ?? [];
}

export function getAvailableBoxes(section: string): number[] | null {
  if (ctx.state.availableBoxes) {
    return ctx.state.availableBoxes[section];
  }
  return null;
}
