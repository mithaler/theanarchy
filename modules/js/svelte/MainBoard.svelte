<script lang="ts">
  import { createRawSnippet, mount, unmount } from "svelte";
  import { checkBox, getAvailableBoxes, type AnarchyContext } from "../context.svelte";
  import OverwhelmReward from "./OverwhelmReward.svelte";
  import PlunderTile from "./cards/PlunderTile.svelte";
  import ScenarioCard from "./cards/ScenarioCard.svelte";
  import type { Values } from "./ResourceChooser.svelte";
  import { multiResourceChoice } from "./sections/utils.svelte";
  import TableArea from "./TableArea.svelte";
  import Tent from "./Tent.svelte";
  import FlyingTokenAnchor from "./FlyingTokenAnchor.svelte";

  const { ctx }: { ctx: AnarchyContext } = $props();
  const { round, scenario, players } = $derived(ctx.data!);
  const meId = $derived(ctx.bga!.players.getCurrentPlayerId());
  const available = $derived(getAvailableBoxes("CASTLE ATTACK") || []);

  function attack() {
    multiResourceChoice(
      ["soldiers", "knights"],
      (values: Values) => {
        const total = (values.get("soldiers") || 0) + (values.get("knights") || 0) * 2;
        return total >= scenario.castleAttackStrCost + 4;
      },
      (values: Values, addlChoice?: string) =>
        checkBox(
          "CASTLE ATTACK",
          round,
          JSON.stringify({ ...Object.fromEntries(values), overwhelmReward: addlChoice }),
        ),
      {
        descriptionmyturn: _(
          "${you} must choose attackers with a total strength of ${expectedStr}, plus more if you wish to overwhelm",
        ),
        args: { expectedStr: scenario.castleAttackStrCost },
      },
      (values: Values, confirm: (values: Values, addlChoice?: string) => Promise<void>) => {
        return createRawSnippet(() => {
          return {
            render: () => `<div style="display: contents"></div>`,
            setup: (target: Element) => {
              const instance = mount(OverwhelmReward, {
                target,
                props: { values, expectedStr: scenario.castleAttackStrCost, confirm },
              });
              return () => unmount(instance);
            },
          };
        });
      },
    );
  }
</script>

<TableArea header={_("Scenario")}>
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
          >
            <FlyingTokenAnchor id="{meId}-CASTLE ATTACK-{idx}" />
          </ScenarioCard>
        </button>
      {/each}
    </div>
  </div>
</TableArea>

<style lang="scss">
  .main-board {
    position: relative;
    max-width: 1200px;
    width: 100%;
    aspect-ratio: 400 / 111;
    container-type: inline-size;
    background-image: url("img/main_board.webp");
    background-size: cover;
    border-radius: 10px;
    box-shadow: 3px 3px 3px rgba(0, 0, 0, 0.8);
  }

  .tents {
    position: absolute;
    display: flex;
    flex-direction: column;
    top: 10.5cqw;
    left: 3cqw;
    gap: 0.5cqw;
  }

  .row {
    display: flex;
    flex-direction: row;
  }

  .plunder-tiles {
    position: absolute;
    left: 13.4cqw;
    top: 1.45cqw;
    gap: 6.03cqw;
  }

  .scenario-cards {
    gap: 1.25cqw;
    position: relative;
    left: 9cqw;
    top: 6.9cqw;

    button {
      width: unset;
    }
  }

  .clickable {
    cursor: pointer;
    box-shadow: 0px 0px 6px 5px rgba(255, 46, 46, 0.9);
  }
</style>
