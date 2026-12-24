<script module lang="ts">
  interface State {
    // this is for revealing hidden attack cards, which are obfuscated to the frontend!
    // we have to refer to this by player ID and position instead
    attackCardFunc?: (playerId: string, pos: number) => void;
  }
  export const state: State = $state({});
</script>

<script lang="ts">
  import AttackCard from "./cards/AttackCard.svelte";
  import PathCard from "./cards/PathCard.svelte";
  import type { PlayerBoardProps } from "./PlayerArea.svelte";

  const { player }: PlayerBoardProps = $props();
  const attackCards = $derived(player.attackCards);
</script>

<div class="player-attack-board">
  <div class="attack-cards">
    {#each Object.values(attackCards) as card, idx (idx)}
      {const clickable = $derived(state.attackCardFunc && card.face === "back")}
      <button
        type="button"
        class={["card-wrapper", { clickable }]}
        disabled={!clickable}
        onclick={state.attackCardFunc ? () => state.attackCardFunc!(player.id, idx + 1) : undefined}
      >
        <AttackCard id={card.id} face={card.face} zoom={0.35} />
      </button>
    {/each}
  </div>
  <div class="board"></div>
  <div class="path-cards">
    {#each player.pathCards as pathCard (pathCard)}
      <div class="path-card-wrapper">
        <PathCard id={pathCard} zoom={0.35} />
      </div>
    {/each}
  </div>
</div>

<style lang="scss">
  .player-attack-board {
    width: 100%;
    max-width: 1000px;
    container-type: inline-size;
  }

  .attack-cards {
    display: flex;
    flex-direction: row;
    margin-bottom: 0.5cqw;
    margin-left: 3.18cqw;

    .card-wrapper {
      zoom: calc(100cqw / 786px);
      margin-right: 2.38cqw;
      width: unset;
    }
  }

  .board {
    position: relative;
    background-image: url("img/player_attack_board.webp");
    background-size: cover;
    width: 100%;
    aspect-ratio: 786 / 171;
    align-self: center;
    z-index: 2;
  }

  .path-cards {
    display: flex;
    flex-direction: row;
    position: relative;
    bottom: 18.58cqw;
    margin-bottom: -18.58cqw;
    margin-left: 2.29cqw;
  }

  .path-card-wrapper {
    zoom: calc(100cqw / 786px);
    margin-right: 2.54cqw;
  }

  .clickable {
    cursor: pointer;
    box-shadow: 0px 0px 6px 5px rgba(255, 46, 46, 0.9);
  }
</style>
