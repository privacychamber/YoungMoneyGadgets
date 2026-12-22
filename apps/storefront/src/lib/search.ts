// Search alias normalization & lightweight Levenshtein typo tolerance for Indian electronics
const ALIAS_MAP: Record<string, string[]> = {
  airbuds: ["earbuds", "tws", "wireless earbuds"],
  airpods: ["earbuds", "tws"],
  tws: ["earbuds", "wireless bluetooth earbuds"],
  earphones: ["earbuds", "neckbands", "headphones"],
  earbuds: ["tws", "airbuds", "wireless bluetooth earbuds"],
  "smart watch": ["smartwatch", "smartwatches", "watch"],
  smartwatch: ["smart watch", "smartwatches", "watch"],
  watch: ["smartwatch", "smartwatches"],
  watches: ["smartwatch", "smartwatches"],
  fireboltt: ["fire-boltt", "fire boltt"],
  "fire boltt": ["fire-boltt"],
  boat: ["boAt", "boat"],
  speaker: ["bluetooth speaker", "party speaker", "soundbar"],
  speakers: ["bluetooth speaker", "party speaker", "soundbar", "carvaan"],
  soundbar: ["soundbars", "home cinema", "mivi"],
  dashcam: ["dash camera", "dash cams", "car tech", "qubo"],
  "dash cam": ["dash camera", "dash cams", "car tech", "qubo"],
  powerbank: ["power bank", "power banks", "charging"],
  "power bank": ["powerbank", "power banks", "charging"],
  charger: ["charging", "charging accessories", "cable", "gan"],
  cable: ["charging", "usb-c", "charging accessories"],
  camera: ["security camera", "dash camera", "qubo"],
  cctv: ["security camera", "home security"],
  radio: ["carvaan", "music player"],
  mouse: ["computer peripherals", "logitech"],
  keyboard: ["computer peripherals", "logitech"],
};

export function normalizeQuery(raw: string): string {
  return raw.toLowerCase().trim().replace(/\s+/g, " ");
}

export function expandQueryTerms(raw: string): string[] {
  const norm = normalizeQuery(raw);
  if (!norm) return [];
  const terms = new Set<string>([norm]);

  if (ALIAS_MAP[norm]) {
    for (const mapped of ALIAS_MAP[norm]) terms.add(mapped.toLowerCase());
  }

  for (const token of norm.split(" ")) {
    if (token.length >= 2) {
      terms.add(token);
      if (ALIAS_MAP[token]) {
        for (const mapped of ALIAS_MAP[token]) terms.add(mapped.toLowerCase());
      }
    }
  }
  return Array.from(terms);
}

export function levenshteinDistance(a: string, b: string): number {
  const m = a.length;
  const n = b.length;
  if (m === 0) return n;
  if (n === 0) return m;
  const dp: number[] = Array.from({ length: n + 1 }, (_, i) => i);
  for (let i = 1; i <= m; i++) {
    let prev = dp[0];
    dp[0] = i;
    for (let j = 1; j <= n; j++) {
      const temp = dp[j];
      const cost = a[i - 1] === b[j - 1] ? 0 : 1;
      dp[j] = Math.min(dp[j] + 1, dp[j - 1] + 1, prev + cost);
      prev = temp;
    }
  }
  return dp[n];
}

export function fuzzyTokenMatch(queryToken: string, candidateText: string): boolean {
  if (!queryToken) return false;
  if (candidateText.includes(queryToken)) return true;
  if (queryToken.length < 4) return false;
  const words = candidateText.split(/[^a-z0-9]+/).filter(Boolean);
  const maxDist = queryToken.length >= 7 ? 2 : 1;
  return words.some((w) => {
    if (Math.abs(w.length - queryToken.length) > maxDist) return false;
    return levenshteinDistance(queryToken, w) <= maxDist;
  });
}
