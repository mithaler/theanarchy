/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * theanarchy implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

import { mount } from "svelte";
import Table from "./svelte/Table.svelte";
import PlayerPanel from "./svelte/PlayerPanel.svelte";
import type {
  AnarchyData,
  AnarchyBga,
  PlayerCounterArgs,
  BoxRewardArgs,
  BoxSet,
  PlayerKey,
  CastleDefender,
  Side,
  Attack,
} from "./context.svelte";
import { ctx, getPlayer } from "./context.svelte";
import {
  Brewhouse,
  CheckBoxes,
  CheckBoxesLoop,
  StValentinesFestival,
  KnightsTraining,
  type StValentinesFestivalArgs,
  Michaelmas,
  type MichaelmasArgs,
  Lammas,
  ChoosePathCards,
  Muster,
  UseTactics,
  AllocateDefenders,
  State,
} from "./states.svelte";

// Must be imported first to be defined as a custom element
import "./svelte/Icon.wc.svelte";
import { flyToken } from "./svelte/FlyingTokenAnchor.svelte";
import { removeCard, showCard } from "./svelte/DomainCardDisplay.svelte";

interface CreateDefenderArgs extends CastleDefender {
  player_id: number;
}

interface UseMusterArgs {
  player_id: number;
  id: number;
  fromSide: Side;
  toSide: Side;
}

interface AttackResolvedArgs {
  player_id: number;
  dead: number[];
  exhausted: number[];
}

interface SpyAttackCardArgs {
  targetPlayerId: number;
  position: number;
  attack: Attack;
}

export class Game {
  bga: AnarchyBga;

  constructor(bga: AnarchyBga) {
    console.log("theanarchy constructor");
    this.bga = bga;

    const states: [string, State<unknown>][] = [
      ["ChoosePathCards", new ChoosePathCards(this, bga)],
      ["CheckBoxes", new CheckBoxes(this, bga)],
      ["CheckBoxesLoop", new CheckBoxesLoop(this, bga)],
      ["KnightsTraining", new KnightsTraining(this, bga)],
      ["StValentinesFestival", new StValentinesFestival(this, bga)],
      ["Brewhouse", new Brewhouse(this, bga)],
      ["Michaelmas", new Michaelmas(this, bga)],
      ["Lammas", new Lammas(this, bga)],
      ["Muster", new Muster(this, bga)],
      ["UseTactics", new UseTactics(this, bga)],
      ["AllocateDefenders", new AllocateDefenders(this, bga)],
    ];
    states.forEach(([name, state]) => this.bga.states.register(name, state));

    // Uncomment the next line to show debug informations about state changes in the console. Remove before going to production!
    this.bga.states.logger = console.log;
  }

  setup(gamedatas: AnarchyData) {
    console.log("Starting game setup", gamedatas);

    // Initialize the Svelte app
    ctx.data = gamedatas;
    ctx.bga = this.bga;

    // set up table
    this.bga.gameArea.getElement().insertAdjacentHTML("beforeend", `<div id="svelte-app"></div>`);
    mount(Table, {
      target: document.getElementById("svelte-app")!,
      props: { ctx },
    });

    // set up player panels
    Object.values(ctx.data!.players).forEach((player) => {
      const divId = `player-panel-${player.id}`;
      const playerId = parseInt(player.id, 10);
      this.bga.playerPanels
        .getElement(playerId)
        .insertAdjacentHTML("beforeend", `<div id="${divId}"></div>`);

      mount(PlayerPanel, {
        target: document.getElementById(divId)!,
        props: {
          player,
          isMe: playerId === this.bga.players.getCurrentPlayerId(),
        },
      });
    });

    this.setupNotifications();
    console.log("Ending game setup");

    // @ts-expect-error: For debugging
    window.game = this;
  }

  setupNotifications() {
    console.log("notifications subscriptions setup");

    // automatically listen to the notifications, based on the `notif_xxx` function on this class.
    // Uncomment the logger param to see debug information in the console about notifications.
    this.bga.notifications.setupPromiseNotifications({
      logger: console.log,
    });
  }

  toIcons(icons: string): string {
    return icons.split(" ").reduce((concat, icon) => {
      if (icon.startsWith("wall")) {
        icon = "wall";
      } else if (icon.startsWith("tower")) {
        icon = "tower";
      } else if (
        [
          "SERFS",
          "SOLDIERS",
          "KNIGHTS",
          "CRAFTSMEN",
          "PATRONS",
          "FOOD",
          "SILVER",
          "MATERIALS",
        ].includes(icon)
      ) {
        // uppercase versions of these are actually production
        icon = `${icon.toLowerCase()}-production`;
      }
      return concat + `<anarchy-icon name="${icon}"></anarchy-icon>`;
    }, "");
  }

  bgaFormatText(log: string, args: Record<string, string | boolean>): object {
    if (log && !args.processed) {
      if (args.rewards) {
        args.rewards = this.toIcons(args.rewards as string);
      }
      if (args.costs) {
        args.costs = this.toIcons(args.costs as string);
      }
      args.processed = true;
    }
    return { log, args };
  }

  async notif_cardChosen(args: { player_id: number; cardId: string }) {
    ctx.data!.players[args.player_id]!.pathCards.push(args.cardId);
  }

  async notif_boxReward(args: BoxRewardArgs) {
    const player = ctx.data!.players[args.player_id]!;

    const section = player.checkedBoxes[args.boxSection] ?? [];
    section.push(args.boxId);
    ctx.data!.players[args.player_id]!.checkedBoxes[args.boxSection] = section;
    if (args.canUndo !== null) {
      ctx.state.canUndo = args.canUndo;
    }

    if (args.rewards) {
      for (const reward of args.rewards.split(" ")) {
        flyToken(
          reward,
          `${args.player_id}-${args.boxSection.toUpperCase()}-${args.boxId}`,
          `${player.id}-${reward.toLowerCase()}`,
        );
        // place multiple tokens separately so they don't stack up
        await new Promise((r) => setTimeout(r, 400));
      }
    }
  }

  async notif_newAvailable(args: BoxSet) {
    // this notification is for states that use basic availableBoxes only
    // sometimes we get this notification late after a state change; if that happens ignore it
    if (
      ["CheckBoxes", "Brewhouse", "Lammas"].includes(ctx.bga!.states.getCurrentPlayerStateName())
    ) {
      ctx.state.availableBoxes = args;
    }
  }

  async notif_newValentinesAvailable(args: StValentinesFestivalArgs) {
    ctx.state.availableBoxes = {
      "ST VALENTINES FESTIVAL": [
        ...(args.availableBoxes.female ?? []),
        ...(args.availableBoxes.male ?? []),
      ],
    };
  }

  async notif_newAvailableWalls(args: PlayerKey[]) {
    ctx.state.availableWalls = args;
  }

  async notif_setPlayerCounter(args: PlayerCounterArgs) {
    (getPlayer(args.playerId)[args.name] as number) = args.value;
  }

  async notif_michaelmasUpdate(args: MichaelmasArgs) {
    Michaelmas.setStateCtx(args);
  }

  async notif_createDefender(args: CreateDefenderArgs) {
    getPlayer(args.player_id).defenders.push(args);
  }

  async notif_useMuster(args: UseMusterArgs) {
    const defender = getPlayer(args.player_id).defenders.find((d) => d.id === args.id);
    if (defender) {
      defender.side = args.toSide;
    }
  }

  async notif_attackResolved(args: AttackResolvedArgs) {
    const player = getPlayer(args.player_id);
    player.defenders = player.defenders.reduce((defs, def) => {
      if (args.dead.includes(def.id)) {
        return defs;
      }
      if (args.exhausted.includes(def.id)) {
        def.exhausted = true;
      }
      return [...defs, def];
    }, [] as CastleDefender[]);
  }

  async notif_roundCleanup() {
    Object.values(ctx.data!.players).forEach((player) => {
      player.attackCards = {};
      player.defenders = [];
    });
  }

  async notif_newAttackCards(args: { player_id: number; cards: Record<number, Attack> }) {
    getPlayer(args.player_id).attackCards = args.cards;
  }

  async notif_uncheckBox(args: { player_id: number; boxSection: string; boxId: number }) {
    const checked = getPlayer(args.player_id).checkedBoxes[args.boxSection];
    const idx = checked.indexOf(args.boxId);
    checked.splice(idx, 1);
  }

  async notif_undo(args: { canUndo: boolean }) {
    ctx.state.canUndo = args.canUndo;
  }

  async notif_spyAttackCard({ targetPlayerId, position, attack }: SpyAttackCardArgs) {
    ctx.data!.players[targetPlayerId].attackCards[position] = attack;
  }

  async notif_domainDraw(args: { player_id: string; cardIds: number[]; hold: boolean }) {
    args.cardIds.forEach((c) => {
      showCard(parseInt(args.player_id, 10), c, args.hold);
    });
  }

  async notif_domainDiscard(args: { player_id: number; cardId: number }) {
    removeCard(args.player_id, args.cardId);
  }

  async notif_addMichaelmasNumber(args: { player_id: number; boxId: number; number: string }) {
    ctx.data!.players[args.player_id].michaelmasNumbers[args.boxId] = args.number;
  }
}
