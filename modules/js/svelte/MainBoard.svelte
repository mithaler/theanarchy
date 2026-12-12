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

  const { ctx }: { ctx: AnarchyContext } = $props();
  const { round, scenario } = $derived(ctx.data!);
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

<div class="main-board">
  <div class="plunder-tiles row">
    <PlunderTile size="big" num={ctx.data!.plunder[1]} />
    <PlunderTile size="big" num={ctx.data!.plunder[2]} />
    <PlunderTile size="small" num={ctx.data!.plunder[3]} />
    <PlunderTile size="small" num={ctx.data!.plunder[4]} />
    <PlunderTile size="small" num={ctx.data!.plunder[5]} />
  </div>
  <div class="scenario-cards row">
    {#each Object.keys(scenario.cards) as scenarioId, idx (scenarioId)}
      {const clickable = $derived(available.includes(idx + 1))}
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

<style lang="scss">
  .main-board {
    position: relative;
    background-size: cover;
    width: 786px;
    height: 218px;
    align-self: center;
    background-image: url("img/main_board.webp");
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
  }
</style>
