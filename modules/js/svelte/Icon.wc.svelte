<svelte:options customElement="anarchy-icon" />

<script module lang="ts">
  const spriteUrl = import.meta.url.slice(0, -19) + "img/icons.webp";
</script>

<script lang="ts">
  const { name, zoom }: { name: string; zoom?: number } = $props();

  // hack to handle icons specifically from SimpleBuilding
  const normalizedName = $derived.by(() => {
    // allcaps becomes lowercase
    if (/^[A-Z]+$/.test(name)) {
      return name.toLowerCase();
    }

    // split by camelCase words, rejoin as kebab-case, and toLower
    return name
      .split(/(?=[A-Z])/)
      .join("-")
      .toLowerCase();
  });
</script>

<div class={["icon", normalizedName]} style:zoom style:--sprite="url({spriteUrl})"></div>

<style lang="scss">
  .icon {
    display: inline-block;
    position: relative;
    vertical-align: middle;
    width: 78px;
    height: 84px;
    zoom: 0.3;
  }

  .icon::before {
    content: "";
    position: absolute;
    left: 50%;
    top: 50%;
    width: var(--sprite-width, 84px);
    height: var(--sprite-height, 84px);
    transform: translate(-50%, -50%);
    background-image: var(--sprite);
    background-repeat: no-repeat;
    background-position: inherit;
  }

  // workers
  .serfs {
    --sprite-width: 41px;
    --sprite-height: 66px;
    width: 41px;
    background-position: -369px -9px;
  }
  .patrons {
    --sprite-width: 68px;
    --sprite-height: 68px;
    width: 41px;
    background-position: -10px -9px;
  }
  .soldiers {
    --sprite-width: 68px;
    --sprite-height: 68px;
    width: 41px;
    background-position: -99px -9px;
  }
  .craftsmen {
    --sprite-width: 68px;
    --sprite-height: 68px;
    width: 41px;
    background-position: -183px -9px;
  }
  .knights {
    --sprite-width: 68px;
    --sprite-height: 68px;
    width: 41px;
    background-position: -267px -9px;
  }

  /* Top-row symbols */
  .influence {
    --sprite-width: 67px;
    --sprite-height: 54px;
    background-position: -516px -15px;
  }
  .worship {
    --sprite-width: 54px;
    --sprite-height: 67px;
    background-position: -599px -7px;
  }
  .loyalty {
    --sprite-width: 69px;
    --sprite-height: 68px;
    background-position: -671px -7px;
  }
  .warcraft {
    --sprite-width: 57px;
    --sprite-height: 67px;
    background-position: -754px -10px;
  }
  .entertainment {
    --sprite-width: 67px;
    --sprite-height: 67px;
    background-position: -834px -11px;
  }
  .female {
    --sprite-width: 50px;
    --sprite-height: 68px;
    background-position: -913px -10px;
  }
  .male {
    --sprite-width: 60px;
    --sprite-height: 60px;
    background-position: -977px -14px;
  }
  .flame {
    --sprite-width: 54px;
    --sprite-height: 67px;
    background-position: -1052px -9px;
  }
  .scroll {
    --sprite-width: 51px;
    --sprite-height: 68px;
    background-position: -1119px -8px;
  }
  .beer {
    --sprite-width: 54px;
    --sprite-height: 58px;
    background-position: -1183px -12px;
  }
  .small-crane {
    --sprite-width: 59px;
    --sprite-height: 69px;
    background-position: -1244px -9px;
  }
  .large-crane {
    --sprite-width: 59px;
    --sprite-height: 69px;
    background-position: -1310px -9px;
  }
  .materials {
    --sprite-width: 69px;
    --sprite-height: 56px;
    background-position: -1381px -16px;
  }
  .tournaments {
    --sprite-width: 71px;
    --sprite-height: 68px;
    background-position: -1459px -10px;
  }
  .governance {
    --sprite-width: 62px;
    --sprite-height: 68px;
    background-position: -1534px -10px;
  }
  .anything {
    --sprite-width: 66px;
    --sprite-height: 69px;
    background-position: -1614px -7px;
  }

  /* Second-row symbols */
  .slash {
    --sprite-width: 13px;
    --sprite-height: 52px;
    background-position: -42px -127px;
  }
  .nummber {
    --sprite-width: 33px;
    --sprite-height: 50px;
    background-position: -91px -128px;
  }
  .plus {
    --sprite-width: 24px;
    --sprite-height: 23px;
    background-position: -159px -144px;
  }
  .leftArrow {
    --sprite-width: 47px;
    --sprite-height: 17px;
    background-position: -224px -146px;
  }
  .rightArrow {
    --sprite-width: 47px;
    --sprite-height: 17px;
    background-position: -318px -146px;
  }
  .serfs-production {
    --sprite-width: 67px;
    --sprite-height: 66px;
    background-position: -519px -94px;
  }
  .bravery {
    --sprite-width: 70px;
    --sprite-height: 67px;
    background-position: -682px -92px;
  }
  .water {
    --sprite-width: 46px;
    --sprite-height: 67px;
    background-position: -765px -96px;
  }
  .hops {
    --sprite-width: 49px;
    --sprite-height: 66px;
    background-position: -822px -96px;
  }
  .malt {
    --sprite-width: 65px;
    --sprite-height: 64px;
    background-position: -881px -97px;
  }
  .foam {
    --sprite-width: 65px;
    --sprite-height: 63px;
    background-position: -956px -97px;
  }
  .silver-production {
    --sprite-width: 63px;
    --sprite-height: 68px;
    background-position: -1041px -96px;
  }
  .tactics {
    --sprite-width: 67px;
    --sprite-height: 65px;
    background-position: -1116px -97px;
  }
  .might {
    --sprite-width: 51px;
    --sprite-height: 68px;
    background-position: -1194px -95px;
  }
  .wall {
    --sprite-width: 63px;
    --sprite-height: 63px;
    background-position: -1259px -99px;
  }
  .silver {
    --sprite-width: 68px;
    --sprite-height: 69px;
    background-position: -1334px -97px;
  }
  .soldiers-production {
    --sprite-width: 65px;
    --sprite-height: 70px;
    background-position: -1422px -99px;
  }
  .knights-production {
    --sprite-width: 66px;
    --sprite-height: 73px;
    background-position: -1499px -97px;
  }
  .materials-production {
    --sprite-width: 68px;
    --sprite-height: 70px;
    background-position: -1350px -178px;
  }
  .muster-tokens {
    --sprite-width: 68px;
    --sprite-height: 67px;
    background-position: -690px -174px;
  }
  .other-players {
    --sprite-width: 59px;
    --sprite-height: 56px;
    background-position: -1591px -104px;
  }

  /* Third-row symbols */
  .black-horse {
    background-position: -504px -168px;
  }
  .white-horse {
    background-position: -588px -168px;
  }
  .food {
    background-position: -758px -168px;
  }
  .patrons-production {
    background-position: -840px -168px;
  }
  .knowledge {
    background-position: -924px -168px;
  }
  .joy {
    --sprite-width: 67px;
    --sprite-height: 65px;
    background-position: -1040px -177px;
  }
  .discontent {
    --sprite-width: 69px;
    --sprite-height: 67px;
    background-position: -1119px -176px;
  }
  .tower {
    --sprite-width: 49px;
    --sprite-height: 67px;
    background-position: -1277px -176px;
  }
  .gate {
    --sprite-width: 61px;
    --sprite-height: 66px;
    background-position: -1203px -177px;
  }
  .mace {
    background-position: -1344px -168px;
  }
  .spear {
    background-position: -1428px -168px;
  }
  .food-production {
    background-position: -1512px -168px;
  }
  .brewhouse {
    background-position: -1596px -168px;
  }

  /* Bottom-row symbols */
  .ladder {
    --sprite-width: 79px;
    --sprite-height: 79px;
    background-position: -8px -225px;
  }
  .saw {
    --sprite-width: 81px;
    --sprite-height: 79px;
    background-position: -106px -225px;
  }
  .scaffolding {
    --sprite-width: 87px;
    --sprite-height: 110px;
    background-position: -213px -225px;
  }
  .ladders {
    --sprite-width: 67px;
    --sprite-height: 71px;
    background-position: -508px -265px;
  }
  .ballista {
    --sprite-width: 76px;
    --sprite-height: 60px;
    background-position: -596px -272px;
  }
  .trebuchet {
    --sprite-width: 80px;
    --sprite-height: 78px;
    background-position: -690px -259px;
  }
  .battering-ram {
    --sprite-width: 73px;
    --sprite-height: 70px;
    background-position: -792px -269px;
  }
  .siege-tower {
    --sprite-width: 66px;
    --sprite-height: 76px;
    background-position: -894px -264px;
  }
  .glass {
    --sprite-width: 79px;
    --sprite-height: 76px;
    background-position: -980px -264px;
  }
  .banner {
    --sprite-width: 75px;
    --sprite-height: 83px;
    background-position: -1076px -259px;
  }
  .rocks {
    --sprite-width: 74px;
    --sprite-height: 70px;
    background-position: -1171px -262px;
  }
  .hot-oil {
    --sprite-width: 63px;
    --sprite-height: 71px;
    background-position: -1263px -267px;
  }
  .logs {
    --sprite-width: 76px;
    --sprite-height: 79px;
    background-position: -1339px -257px;
  }
  .bolts {
    --sprite-width: 69px;
    --sprite-height: 69px;
    background-position: -1432px -261px;
  }
  .covers {
    --sprite-width: 69px;
    --sprite-height: 70px;
    background-position: -1515px -259px;
  }
</style>
