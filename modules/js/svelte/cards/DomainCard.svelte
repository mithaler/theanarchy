<script lang="ts">
  import type { CardFace } from "./FlippingCard.svelte";
  import FlippingCard from "./FlippingCard.svelte";

  interface Props {
    id: number;
    playerColor: "red" | "blue" | "yellow" | "green";
    face: CardFace;
  }
  const { id, playerColor, face }: Props = $props();
  const scale = 0.43;
</script>

<div>
  <FlippingCard displayed={face} {scale}>
    {#snippet front()}
      <div class={["domain-card", `domain-card-front-${id}`]}></div>
    {/snippet}
    {#snippet back()}
      <div class={["domain-card", `domain-card-back-${playerColor}`]}></div>
    {/snippet}
  </FlippingCard>
</div>

<style lang="scss">
  .domain-card {
    background-image: url("img/player_cards.webp");
    background-repeat: no-repeat;
    display: inline-block;
    width: 305px;
    height: 475px;
  }

  .domain-card-back-red {
    background-position: -306px -0px;
  }

  .domain-card-back-blue {
    background-position: -612px -0px;
  }

  .domain-card-back-yellow {
    background-position: -918px -0px;
  }

  .domain-card-back-green {
    background-position: -0px -0px;
  }

  .domain-card-front-1 {
    background-position: -1224px -0px;
  }

  .domain-card-front-2 {
    background-position: -1530px -0px;
  }

  .domain-card-front-3 {
    background-position: -1836px -0px;
  }

  .domain-card-front-4 {
    background-position: -0px -476px;
  }

  .domain-card-front-5 {
    background-position: -306px -476px;
  }

  .domain-card-front-6 {
    background-position: -612px -476px;
  }

  .domain-card-front-7 {
    background-position: -918px -476px;
  }

  .domain-card-front-8 {
    background-position: -1224px -476px;
  }

  .domain-card-front-9 {
    background-position: -1530px -476px;
  }

  .domain-card-front-10 {
    background-position: -1836px -476px;
  }

  .domain-card-front-11 {
    background-position: -0px -952px;
  }

  .domain-card-front-12 {
    background-position: -306px -952px;
  }

  .domain-card-front-13 {
    background-position: -612px -952px;
  }

  .domain-card-front-14 {
    background-position: -918px -952px;
  }

  .domain-card-front-15 {
    background-position: -1224px -952px;
  }

  .domain-card-front-16 {
    background-position: -1530px -952px;
  }

  .domain-card-front-17 {
    background-position: -1836px -952px;
  }

  .domain-card-front-18 {
    background-position: -0px -1428px;
  }

  .domain-card-front-19 {
    background-position: -306px -1428px;
  }

  .domain-card-front-20 {
    background-position: -612px -1428px;
  }

  .domain-card-front-21 {
    background-position: -918px -1428px;
  }

  .domain-card-front-23 {
    background-position: -1224px -1428px;
  }

  .domain-card-front-22 {
    background-position: -1530px -1428px;
  }

  .domain-card-front-24 {
    background-position: -1836px -1428px;
  }
</style>
