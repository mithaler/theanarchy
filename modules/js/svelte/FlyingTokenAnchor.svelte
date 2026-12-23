<script module lang="ts">
  import { cubicInOut } from "svelte/easing";
  import { crossfade, scale } from "svelte/transition";
  import Icon from "./Icon.wc.svelte";
  import { SvelteSet } from "svelte/reactivity";

  const [send, receive] = crossfade({
    duration: 1500,
    easing: cubicInOut,
    fallback: (node) => scale(node, { duration: 200, start: 0.2 }),
  });

  interface FlyingToken {
    id: string;
    icon: string;
    srcId: string;
    destId: string;
    phase: "appearing" | "flying";
  }
  const tokens = $state<{ list: FlyingToken[] }>({ list: [] });
  const existingIds: SvelteSet<string> = new SvelteSet();

  export async function flyToken(icon: string, srcId: string, destId: string) {
    if (!existingIds.has(`src-${srcId}`) || !existingIds.has(`dest-${destId}`)) {
      // targets don't exist, bail
      return;
    }

    const tokenId = crypto.randomUUID();
    const token: FlyingToken = { id: tokenId, icon, srcId, destId, phase: "appearing" };

    // mount in src
    tokens.list.push(token);

    // wait a bit
    await new Promise((r) => setTimeout(r, 250));

    // switch phase: unmount from sourceId, mount in targetId
    const item = tokens.list.find((r) => r.id === tokenId);
    if (item) item.phase = "flying";

    // wait for animation
    await new Promise((r) => setTimeout(r, 2000));

    // remove from targetId
    tokens.list = tokens.list.filter((r) => r.id !== tokenId);
  }
</script>

<script lang="ts">
  interface Props {
    id: string;
    type: "src" | "dest";
  }
  const { id, type }: Props = $props();
  const activeTokens = $derived(
    tokens.list.filter((t) =>
      type === "src" ? t.srcId === id && t.phase === "appearing" : t.destId === id && t.phase === "flying",
    ),
  );

  $effect(() => {
    const key = `${type}-${id}`;
    existingIds.add(key);
    return () => existingIds.delete(key);
  });
</script>

<div class="token-anchor">
  {#each activeTokens as token (token.id)}
    <div class="token" in:receive={{ key: token.id }} out:send={{ key: token.id }}>
      <Icon name={token.icon} />
    </div>
  {/each}
</div>

<style lang="scss">
  .token-anchor {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    pointer-events: none;
  }

  .token {
    // hack to ensure multiple tokens land in the same place
    grid-area: 1 / 1;
    z-index: 9999;
  }
</style>
