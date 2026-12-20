<script lang="ts">
  interface Props {
    size: "small" | "big";
    num: number;
  }
  const { size, num }: Props = $props();
</script>

<div class="plunder-tile tile-{size}-{num}"></div>

<style lang="scss">
  .plunder-tile {
    width: calc(227 * var(--px));
    height: calc(113 * var(--px));
    background-image: url("img/plunder_tiles.webp");
    background-size: calc(687 * var(--px));
    zoom: 0.395;
  }

  /* I don't think we actually need these
  .tile-back-big {
    background-position: calc(-1 * var(--px)) calc(-1 * var(--px));
  }

  .tile-back-small {
    background-position: calc(-230 * var(--px)) calc(-1 * var(--px));
  }*/

  .tile-small-2 {
    background-position: calc(-1 * var(--px)) calc(-116 * var(--px));
  }

  .tile-small-3 {
    background-position: calc(-230 * var(--px)) calc(-116 * var(--px));
  }

  .tile-small-4 {
    background-position: calc(-1 * var(--px)) calc(-231 * var(--px));
  }

  .tile-small-5 {
    background-position: calc(-230 * var(--px)) calc(-231 * var(--px));
  }

  .tile-small-1 {
    background-position: calc(-459 * var(--px)) calc(-1 * var(--px));
  }

  .tile-big-1 {
    background-position: calc(-459 * var(--px)) calc(-116 * var(--px));
  }

  .tile-big-2 {
    background-position: calc(-459 * var(--px)) calc(-231 * var(--px));
  }

  .tile-big-5 {
    background-position: calc(-1 * var(--px)) calc(-346 * var(--px));
  }

  .tile-big-4 {
    background-position: calc(-230 * var(--px)) calc(-346 * var(--px));
  }

  .tile-big-3 {
    background-position: calc(-459 * var(--px)) calc(-346 * var(--px));
  }
</style>
