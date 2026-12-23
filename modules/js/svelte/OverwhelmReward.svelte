<script lang="ts">
  import type { Values } from "./ResourceChooser.svelte";
  import Icon from "./Icon.wc.svelte";
  import BgaButton from "./BgaButton.svelte";

  interface Props {
    values: Values;
    expectedStr: number;
    confirm: (values: Values, addlChoice?: string) => Promise<void>;
  }
  const { values, expectedStr, confirm }: Props = $props();
  const currStr = $derived((values.get("soldiers") || 0) + (values.get("knights") || 0) * 2);
  const overwhelmStr = $derived(currStr - expectedStr);
</script>

<div class="overwhelmer">
  <div class="overwhelm-label">
    {#if overwhelmStr < 2}
      {_("Overwhelm Reward: (none)")}
    {:else if overwhelmStr === 2}
      {_("Overwhelm Reward:")}<Icon name="food" />
    {:else if overwhelmStr >= 3}
      {_("Select Overwhelm Reward:")}
    {/if}
  </div>
  <div class="buttons">
    {#if overwhelmStr <= 2}
      <BgaButton
        color="blue"
        disabled={currStr < expectedStr || overwhelmStr === 1}
        onclick={() => confirm(values)}
      >
        {_("Attack")}
      </BgaButton>
    {:else if overwhelmStr === 3}
      <BgaButton color="blue" onclick={() => confirm(values, "materials")}>
        <Icon name="materials" />
      </BgaButton>
      <BgaButton color="blue" onclick={() => confirm(values, "silver")}>
        <Icon name="silver" />
      </BgaButton>
    {:else if overwhelmStr === 4}
      <BgaButton color="blue" onclick={() => confirm(values, "BRAVERY")}>
        <Icon name="bravery" />
      </BgaButton>
      <BgaButton color="blue" onclick={() => confirm(values, "patrons")}>
        <Icon name="patrons" />
      </BgaButton>
      <BgaButton color="blue" onclick={() => confirm(values, "craftsmen")}>
        <Icon name="craftsmen" />
      </BgaButton>
    {/if}
  </div>
</div>

<style lang="scss">
  .overwhelmer {
    display: flex;
    flex-direction: column;
    width: 203px;
    height: 72px;
    justify-content: flex-start;
  }

  .overwhelm-label {
    font-size: 90%;
    font-weight: normal;
  }
</style>
