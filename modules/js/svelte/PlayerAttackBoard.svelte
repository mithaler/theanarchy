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
  import PlayerCardDisplay from "./PlayerCardDisplay.svelte";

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
        <div class="card-visual">
          <AttackCard id={card.id} face={card.face} scale={0.35} />
        </div>
      </button>
    {/each}
  </div>
  <div class="board">
    <PlayerCardDisplay {player} />
  </div>
  <div class="path-cards">
    {#each player.pathCards as pathCard (pathCard)}
      <div class="path-card-wrapper">
        <PathCard id={pathCard} scale={0.35} />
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
      position: relative;
      display: block;
      padding: 0;
      width: 13.58cqw;
      height: 21.15cqw;
      margin-right: 2.38cqw;
    }

    .card-visual {
      position: absolute;
      top: 0;
      left: 0;
      transform: scale(calc(100cqw / 786px));
      transform-origin: top left;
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
    width: 17.06cqw;
    height: 27.16cqw;
    margin-right: 2.54cqw;

    :global(.goal-frame) {
      transform: scale(calc(100cqw / 786px));
      transform-origin: top left;
    }
  }

  .clickable {
    cursor: pointer;
    box-shadow: 0px 0px 6px 5px rgba(255, 46, 46, 0.9);
  }
</style>
