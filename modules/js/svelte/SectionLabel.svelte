<script lang="ts">
  import Tooltip from "./Tooltip.svelte";

  const { id, left, top }: { id: string; left: number; top: number } = $props();

  function formatIcons(format: string): string {
    return format.replace(
      /\$\{(\w+)\}/g,
      (match) => `<anarchy-icon name="${match.slice(2, -1)}"></anarchy-icon>`,
    );
  }

  const LABELS: Record<string, { label: string; tooltip: string }> = {
    GATE: {
      label: _("GATE"),
      tooltip: formatIcons(
        _(
          "Pay ${craftsmen} ${materials} to upgrade your ${gate} and receive either ${patrons} or ${might}.",
        ),
      ),
    },
    TOWER: {
      label: _("TOWERS"),
      tooltip: formatIcons(
        _(
          "Pay ${craftsmen} ${materials} to upgrade one of your ${tower} and receive either ${patrons} or ${might}.",
        ),
      ),
    },
    WALL: {
      label: _("WALLS"),
      tooltip: formatIcons(
        _(
          "Pay ${craftsmen} ${materials} to upgrade one of your ${wall} and possibly receive either ${patrons} or ${might}.",
        ),
      ),
    },
    MOAT: {
      label: _("MOAT"),
      tooltip: formatIcons(
        _(
          "Pay ${soldiers} or ${serfs} work towards upgrading your ${moat} and possibly earning ${materials} and ${might}.",
        ),
      ),
    },
    "QUARRY & FOREST": {
      label: _("QUARRY & FOREST"),
      tooltip: formatIcons(
        _(
          "Pay ${serfs} earn ${materials} and work towards upgrading your ${materials} production every round.",
        ),
      ),
    },
    FARMS: {
      label: _("FARMS"),
      tooltip: formatIcons(
        _(
          "Pay ${serfs} earn ${food} and work towards upgrading your ${food} production every round.",
        ),
      ),
    },
    "TRAINING GROUNDS": {
      label: _("TRAINING GROUNDS"),
      tooltip: formatIcons(
        _(
          "Pay ${serfs} earn ${soldiers} and work towards upgrading your ${soldiers} production every round.",
        ),
      ),
    },
  };
  const label = LABELS[id];
</script>

{#if label}
  <div class="label-outer" style:--left="{left}cqw" style:--top="{top}cqw">
    <Tooltip html={label.tooltip}>
      <div class="section-label game-text">{label.label}</div>
    </Tooltip>
  </div>
{/if}

<style lang="scss">
  .label-outer {
    position: relative; // move with the row it's part of
    left: var(--left);
    top: var(--top);
  }

  .section-label {
    position: absolute;
    display: flex;
    width: 8cqw;
    height: 3cqw;
    align-items: center;
    font-size: small;
    color: black;
    cursor: help;
    line-height: 1.5cqw;
  }
</style>
