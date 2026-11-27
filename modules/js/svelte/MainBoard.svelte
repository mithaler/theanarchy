<script lang="ts">
  import {
    checkBox,
    getAvailableBoxes,
    type AnarchyContext,
  } from "../context.svelte";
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
  <div class="scenario-cards">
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

  .scenario-cards {
    display: flex;
    flex-direction: row;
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
