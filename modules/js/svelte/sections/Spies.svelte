<script lang="ts">
  import { getBga } from "../../context.svelte";
  import Checkbox, { getState, type ChoiceFunc } from "../Checkbox.svelte";
  import { state } from "../PlayerAttackBoard.svelte";
  import {
    addCancelButton,
    ids,
    restoreCheckBoxesPrivateState,
    setCheckBoxesClientState,
    type SectionProps,
  } from "./utils.svelte";

  const { isMe, player, availableBoxes, checkedBoxes }: SectionProps = $props();

  function knowledgeClick(doCheck: ChoiceFunc) {
    const bga = getBga();

    setCheckBoxesClientState("revealAttackCard", {
      descriptionmyturn: _("You must select a face-down attack card to reveal"),
    });
    addCancelButton(bga, () => (state.attackCardFunc = undefined));

    state.attackCardFunc = (playerId: string, pos: number) => {
      doCheck(`${playerId},${pos}`);
      state.attackCardFunc = undefined;
      restoreCheckBoxesPrivateState(bga);
    };
  }
</script>

<!-- These two rows overlap each other! -->
<div class="spies spies-setup">
  {#each ids(6) as id (id)}
    <div class="box-wrapper box-wrapper-{id}">
      <Checkbox
        playerId={player.id}
        section="SPIES"
        boxId={id}
        state={getState(id, isMe, checkedBoxes, availableBoxes)}
        width={[2, 4, 6].includes(id) ? "22px" : undefined}
      />
    </div>
  {/each}
</div>

<div class="spies spies-knowledge">
  {#each ids(5) as knowledge (knowledge)}
    {const id = knowledge + 6}
    <div class="box-wrapper box-wrapper-{id}">
      <!-- TODO: onclick to choose the card target! -->
      <Checkbox
        playerId={player.id}
        section="SPIES"
        boxId={id}
        state={getState(id, isMe, checkedBoxes, availableBoxes)}
        click={knowledgeClick}
      />
    </div>
  {/each}
</div>

<style lang="scss">
  .spies {
    position: absolute;
    top: 136px;
    display: flex;
    flex-direction: row;
  }

  .spies-setup {
    left: 321px;

    // fallout from having two overlapping rows
    .box-wrapper-3,
    .box-wrapper-4,
    .box-wrapper-5,
    .box-wrapper-6 {
      z-index: 2;
    }

    .box-wrapper-3 {
      margin-left: 94.2px;
    }

    .box-wrapper-5 {
      margin-left: 111px;
    }
  }

  .spies-knowledge {
    margin-left: 369px;

    .box-wrapper-8 {
      margin-left: 116px;
    }

    .box-wrapper-10 {
      margin-left: 115px;
    }
  }
</style>
