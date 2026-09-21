module.exports = {
  content: [
    "./*.php",
    "./template-parts/**/*.php",
    "./inc/**/*.php",
    "./assets/js/**/*.js",
  ],
  safelist: ["children", "comment-children", "custom-logo"],
  theme: {
    extend: {
      colors: {
        paper: "#fdfaf4",
        pencil: "#2c2c2c",
        bluepen: "#2255aa",
        redmark: "#cc3322",
        yellowhi: "#f5e642",
        muted: "#888880",
        cream: "#ccc8b4",
        ink: "#2c2c2c",
        brick: "#cc3322",
        forest: "#2255aa",
        gold: "#f5e642",
        tan: "#888880",
      },
      fontFamily: {
        hand: ['"Caveat"', "cursive"],
        body: ['"Lato"', "sans-serif"],
        display: ['"Caveat"', "cursive"],
        code: ['"IBM Plex Mono"', "Menlo", "monospace"],
      },
      maxWidth: {
        content: "1280px",
      },
    },
  },
  plugins: [],
};
