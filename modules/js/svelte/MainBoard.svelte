<script lang="ts">
  import {
    checkBox,
    getAvailableBoxes,
    type AnarchyContext,
  } from "../context.svelte";
  import PlunderTile from "./cards/PlunderTile.svelte";
  import ScenarioCard from "./cards/ScenarioCard.svelte";
  import type { Values } from "./ResourceChooser.svelte";
  import { multiResourceChoice } from "./sections/utils.svelte";
  import Tent from "./Tent.svelte";

  const { ctx }: { ctx: AnarchyContext } = $props();
  const { round, scenario, players } = $derived(ctx.data!);
  const meId = $derived(ctx.bga!.players.getCurrentPlayerId());
  const available = $derived(getAvailableBoxes("CASTLE ATTACK") || []);

  function attack() {
    multiResourceChoice(
      ["soldiers", "knights"],
      (values: Values) => {
        const total =
          (values.get("soldiers") || 0) + (values.get("knights") || 0) * 2;
        return total >= scenario.castleAttackStrCost;
      },
      (values: Values) =>
        checkBox(
          "CASTLE ATTACK",
          round,
          JSON.stringify(Object.fromEntries(values)),
        ),
      {
        descriptionmyturn: _(
          "${you} must choose attackers with a total strength of ${expectedStr}",
        ),
        args: { expectedStr: scenario.castleAttackStrCost },
      },
    );
  }
</script>

<div class="main-board-outer">
  <div class="main-board">
    <div class="plunder-tiles row">
      <PlunderTile size="big" num={ctx.data!.plunder[1]} />
      <PlunderTile size="big" num={ctx.data!.plunder[2]} />
      <PlunderTile size="small" num={ctx.data!.plunder[3]} />
      <PlunderTile size="small" num={ctx.data!.plunder[4]} />
      <PlunderTile size="small" num={ctx.data!.plunder[5]} />
    </div>
    <div class="tents">
      <Tent player={players[meId]} />
      {#each Object.values(players).filter((p) => p.id !== meId.toString()) as player (player.id)}
        <Tent {player} />
      {/each}
    </div>
    <div class="scenario-cards row">
      {#each Object.keys(scenario.cards) as scenarioId, idx (scenarioId)}
        {const clickable = $derived(!ctx.locked && available.includes(idx + 1))}
        <button
          class={["scenario-card", { clickable }]}
          onclick={clickable ? attack : undefined}
          disabled={!clickable}
        >
          <ScenarioCard
            face={round <= idx + 1 ? "front" : "back"}
            mode={scenario.mode}
            num={scenarioId}
            zoom={0.25}
          />
        </button>
      {/each}
    </div>
  </div>
</div>

<style lang="scss">
  .main-board-outer {
    padding: 1em 0 1em 0.5em;
    background-color: rgba(255, 255, 255, 0.3);
    border-radius: 10px;
  }

  .main-board {
    position: relative;
    background-size: cover;
    width: 786px;
    height: 218px;
    align-self: center;
    background-image: url("img/main_board.webp");
    border-radius: 10px;
    box-shadow: 3px 3px 3px rgba(0, 0, 0, 0.8);
  }

  .tents {
    position: absolute;
    display: flex;
    flex-direction: column;
    top: 83px;
    left: 24px;
    gap: 4px;
  }

  .row {
    display: flex;
    flex-direction: row;
  }

  .plunder-tiles {
    position: absolute;
    left: 105.5px;
    top: 11.5px;
    gap: 48.2px;
  }

  .scenario-cards {
    gap: 10.4px;
    position: relative;
    left: 71.4px;
    top: 54.8px;

    button {
      width: unset;
    }
  }

  .clickable {
    cursor: pointer;
    box-shadow: 0px 0px 6px 5px rgba(255, 46, 46, 0.9);
  }
</style>
