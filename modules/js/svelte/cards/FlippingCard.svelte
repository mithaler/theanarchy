<script lang="ts">
  import type { Snippet } from "svelte";
  export type CardFace = "front" | "back";

  interface Props {
    front: Snippet;
    back: Snippet;
    displayed: CardFace;
    scale?: number;
  }
  const { front, back, displayed, scale }: Props = $props();
</script>

<div class="card-frame" style:--card-scale={scale ?? 1}>
  <div class="flipper">
    <div class={["card", "two-sided", { "show-front": displayed === "front" }]}>
      <div class="card-face front-face">{@render front()}</div>
      <div class="card-face back-face">{@render back()}</div>
    </div>
  </div>
</div>

<style lang="scss">
  .card-frame {
    width: calc(305px * var(--card-scale));
    height: calc(475px * var(--card-scale));
  }

  .flipper {
    display: inline-block;
    perspective: 1000px;
    transform: scale(var(--card-scale));
    transform-origin: top left;
  }

  .card-face {
    position: absolute;
    inset: 0;
    backface-visibility: hidden;
    border-radius: inherit;
    box-shadow: 3px 3px 3px #000000a0;
    overflow: hidden;
  }

  .two-sided {
    position: relative;
    background: none;
    transform: rotateY(180deg);

    display: inline-block;
    width: 305px;
    height: 475px;
    background-repeat: no-repeat;
    border-radius: 12px;
    transition: transform 0.4s;
    transform-style: preserve-3d;
  }

  .two-sided.show-front {
    transform: rotateY(0deg);
  }

  .back-face {
    transform: rotateY(180deg);
  }
</style>
