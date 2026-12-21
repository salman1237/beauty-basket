// usage: node scripts/set_state.js F01 passing "evidence text"
const fs = require("fs");
const [id, state, ...ev] = process.argv.slice(2);
const d = JSON.parse(fs.readFileSync("feature_list.json", "utf8"));
const f = d.features.find(x => x.id === id);
if (!f) { console.error("no such feature " + id); process.exit(1); }
f.state = state;
if (ev.length) f.evidence = ev.join(" ");
fs.writeFileSync("feature_list.json", JSON.stringify(d, null, 2) + "\n");
