# Sidelight

A chip leaks a faint electromagnetic signal while it runs, and the signal changes
with the data the chip is handling. Point an antenna at an AES encryption and, with
enough recordings, you can read the secret key one byte at a time. This project works
through the public **ASCAD** recordings and rebuilds two well-known attacks on them,
then asks a question neither paper settles: when the recordings are knocked out of
alignment, is a deep network actually the thing that saves you?

The short answer found here: line the traces up first, and a classic attack from the
2000s beats the neural networks both papers lean on.

## The two attacks

| Folder | Source | What it shows |
|---|---|---|
| [ascad](ascad/README.md) | Prouff et al., *Study of Deep Learning Techniques for Side-Channel Analysis and Introduction to ASCAD Database*, 2018 | The reference network has 66.7M weights. It recovers the key, but a plain template attack matches it once the traces are aligned. |
| [small_cnn](small_cnn/README.md) | Zaid et al., *Methodology for Efficient CNN Architectures in Profiling Attacks*, TCHES 2020 | A network **3,900× smaller** recovers the same key in 94 traces, and handles shifts the big one never could. |

"Traces needed" is how many recordings the attack must add up before the right key byte
stands out. Lower is better. Full per-claim tables are in each folder's `claims.md`.

## The headline result

The recordings come in three versions: aligned, and randomly shifted by up to 50 or 100
samples (the papers do this to imitate an imperfect trigger). Numbers are attack traces
to recover one key byte; **not found** means the key never separated within 5,000 traces.

| Attack | Aligned | Shift ≤50 | Shift ≤100 |
|---|---|---|---|
| Template attack (classic, ~2002) | 314 | 4,772 | not found |
| ASCAD MLP (authors' network) | 715 | not found | not found |
| ASCAD CNN, 66.7M weights (authors') | 441 | not found | not found |
| Small CNN, 16,960 weights (authors') | 94 | 147 | 139 |
| **Align first, then template attack** | 314 | **309** | **299** |
| **Align first, then the smallest CNN** | 94 | **107** | **115** |

Aligning a shifted trace takes about 20 seconds, never looks at the key, and lands
72–74% of traces on the exact right sample. Once aligned, the shift stops mattering and
the simplest attack is back in front. The lesson is not that networks are useless — the
shift here moves each trace in one rigid piece, which is the easy case — but that the
cheap preparation step deserves to be tried before any model is trained.

## What this is careful about

- **Public data only.** The ASCAD traces are published by ANSSI; the scripts download
  them and check every file against ANSSI's own SHA-256 values before using them.
- **One key, one chip, one byte.** As in both papers. A real attacker profiles one chip
  and attacks another, which is harder; this is a reproduction, not an operational tool.
- **Honest about training.** The large CNN needs a GPU, so its published weights are used
  and said to be. Where networks were trained here, every seed is reported — including the
  runs that failed, because one lucky seed would hide how unreliable the small network is
  to train.
- **`SEED = 42` everywhere**, and exact package versions pinned, so a rerun gives the same
  numbers.

## Run it

```
python3.12 -m venv .venv
.venv/bin/pip install -r requirements.txt
.venv/bin/python -m pytest              # 11 tests, no downloads, ~3 s

.venv/bin/python -m ascad.check_data    # fetch + verify the traces (~140 MB)
.venv/bin/python -m ascad.template      # classic attack, ~10 s
.venv/bin/python -m ascad.extension     # align-then-attack, ~1 min
.venv/bin/python -m small_cnn.pretrained  # smallest network + the extension
```

Run every command from the repo root. Data is downloaded, never stored in the repo.
