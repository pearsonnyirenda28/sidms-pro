<template>
  <!--
    CIA-Confidentiality: a deterrent watermark, not an access control.
    Print-blocking stops the browser's print function, but not a phone
    camera pointed at the screen — this bakes the viewer's identity and
    a timestamp into the visible content itself so any leaked copy
    (photo, screenshot, or legitimately-printed page) can be traced
    back to who viewed it and when.
  -->
  <div class="sidms-watermark" :style="bgStyle" aria-hidden="true"></div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  orgName:        { type: String, default: 'SIDMS-PRO' },
  userName:       { type: String, required: true },
  userEmail:      { type: String, default: '' },
  timestamp:      { type: String, default: () => new Date().toLocaleString() },
  classification: { type: String, default: 'CONFIDENTIAL' },
});

function escapeXml(s) {
  return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

const bgStyle = computed(() => {
  const line = [
    props.classification,
    props.orgName,
    props.userName,
    props.userEmail,
    props.timestamp,
  ].filter(Boolean).join('   •   ');

  const text = escapeXml(line);

  // Tiled SVG pattern: three offset rows of rotated text so the tile
  // repeats seamlessly in both directions without obvious seams.
  const svg = `<svg xmlns='http://www.w3.org/2000/svg' width='560' height='320'>` +
    `<text x='-40' y='60'  font-size='13' font-family='monospace' fill='rgba(100,100,100,0.55)' transform='rotate(-28 280 160)'>${text}</text>` +
    `<text x='-40' y='170' font-size='13' font-family='monospace' fill='rgba(100,100,100,0.55)' transform='rotate(-28 280 160)'>${text}</text>` +
    `<text x='-40' y='280' font-size='13' font-family='monospace' fill='rgba(100,100,100,0.55)' transform='rotate(-28 280 160)'>${text}</text>` +
    `</svg>`;

  const encoded = encodeURIComponent(svg).replace(/'/g, '%27').replace(/"/g, '%22');

  return {
    backgroundImage: `url("data:image/svg+xml,${encoded}")`,
    backgroundRepeat: 'repeat',
  };
});
</script>

<style scoped>
.sidms-watermark {
  position: absolute;
  inset: 0;
  z-index: 30;
  pointer-events: none;
  user-select: none;
}

/* Shown on screen by default. Print visibility is controlled by the
   parent page via the .print-allowed-watermarked / .print-blocked
   classes, since whether a watermark should survive into print
   depends on the document's print_protected flag at runtime. */
@media print {
  .sidms-watermark {
    position: fixed;
  }
}
</style>
