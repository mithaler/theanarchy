<script lang="ts">
  import type { Snippet } from "svelte";

  interface Props {
    color: "blue" | "gray" | "red";
    disabled: boolean;
    children: Snippet;
    onclick: () => void;
  }
  const {
    color = "blue",
    children,
    onclick,
    disabled = false,
  }: Props = $props();
</script>

<button
  type="button"
  class={[
    "action-button",
    "margin-right",
    "bgabutton",
    "bgabutton_" + color,
    { disabled },
  ]}
  {onclick}
  {disabled}
>
  {@render children()}
</button>

<style lang="scss">
  .margin-right {
    // This is just to equal the 10px left BGA adds
    margin-right: 10px;
  }
</style>
