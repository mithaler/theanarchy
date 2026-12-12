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
    width: 227px;
    height: 113px;
    background-image: url("img/plunder_tiles.webp");
    zoom: 0.255;
  }

  /* I don't think we actually need these
  .tile-back-big {
    background-position: -1px -1px;
  }

  .tile-back-small {
    background-position: -230px -1px;
  }*/

  .tile-small-2 {
    background-position: -1px -116px;
  }

  .tile-small-3 {
    background-position: -230px -116px;
  }

  .tile-small-4 {
    background-position: -1px -231px;
  }

  .tile-small-5 {
    background-position: -230px -231px;
  }

  .tile-small-1 {
    background-position: -459px -1px;
  }

  .tile-big-1 {
    background-position: -459px -116px;
  }

  .tile-big-2 {
    background-position: -459px -231px;
  }

  .tile-big-5 {
    background-position: -1px -346px;
  }

  .tile-big-4 {
    background-position: -230px -346px;
  }

  .tile-big-3 {
    background-position: -459px -346px;
  }
</style>
