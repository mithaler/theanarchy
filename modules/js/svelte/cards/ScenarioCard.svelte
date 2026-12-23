<script lang="ts">
  import type { Snippet } from "svelte";

  interface Props {
    face: "front" | "back";
    mode: "siege" | "classic";
    num: string;
    children: Snippet;
  }
  const { face, mode, num, children }: Props = $props();
</script>

<div class={["scenario", "card", `${mode}-${face}`, `${mode}-${face}-${num}`]}>
  {@render children()}
</div>

<style lang="scss">
  .card {
    position: relative;
    zoom: 0.385;
    width: calc(383 * var(--px));
    height: calc(610 * var(--px));
    z-index: 2;
    border-radius: 12px;
    box-shadow: 3px 3px 3px rgba(0, 0, 0, 0.6274509804);
  }

  .classic-front {
    background-image: url("img/classic_scenario_fronts.webp");
    background-size: calc(1925 * var(--px)) auto;
  }

  .classic-front-1 {
    background-position: calc(-1 * var(--px)) calc(-1 * var(--px));
  }

  .classic-front-2 {
    background-position: calc(-386 * var(--px)) calc(-1 * var(--px));
  }

  .classic-front-4 {
    background-position: calc(-771 * var(--px)) calc(-1 * var(--px));
  }

  .classic-front-3 {
    background-position: calc(-1156 * var(--px)) calc(-1 * var(--px));
  }

  .classic-front-5 {
    background-position: calc(-1 * var(--px)) calc(-613 * var(--px));
  }

  .classic-front-7 {
    background-position: calc(-386 * var(--px)) calc(-613 * var(--px));
  }

  .classic-front-6 {
    background-position: calc(-771 * var(--px)) calc(-613 * var(--px));
  }

  .classic-front-8 {
    background-position: calc(-1156 * var(--px)) calc(-613 * var(--px));
  }

  .classic-front-10 {
    background-position: calc(-1541 * var(--px)) calc(-1 * var(--px));
  }

  .classic-front-9 {
    background-position: calc(-1541 * var(--px)) calc(-613 * var(--px));
  }

  .classic-front-11 {
    background-position: calc(-1 * var(--px)) calc(-1225 * var(--px));
  }

  .classic-front-12 {
    background-position: calc(-386 * var(--px)) calc(-1225 * var(--px));
  }

  .classic-front-13 {
    background-position: calc(-771 * var(--px)) calc(-1225 * var(--px));
  }

  .classic-front-14 {
    background-position: calc(-1156 * var(--px)) calc(-1225 * var(--px));
  }

  .classic-front-15 {
    background-position: calc(-1541 * var(--px)) calc(-1225 * var(--px));
  }
</style>
