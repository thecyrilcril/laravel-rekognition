# Changelog

All notable changes to `laravel-rekognition` will be documented in this file.

## v0.1.1 — Public API tidy-up

- Added `rules()` to the `AnalyzesFaces`, `AnalyzesLabels` and `AnalyzesText` contracts. The concrete analyzers and the fakes already exposed it; putting it on the contract means a consumer that type-hints the interface can read the resolved thresholds (defaults → profile → `with()`) without reaching into `Support\ProfileRepository`.
- Removed the undocumented `client()` accessor from the analyzers. It leaked the AWS SDK client through the package surface and was absent from the fakes, so any code that relied on it would break under `Rekognition::fake()`. Test the SDK singleton through the container instead.
- Installation docs now use `composer require`; the package is published on Packagist and the GitHub-token instructions are gone.

## v0.1.0 — Initial release

- Three Rekognition capabilities behind one contract: `Rekognition::faces()` (`DetectFaces`), `Rekognition::labels()` (`DetectLabels` with `IMAGE_PROPERTIES`) and `Rekognition::text()` (`DetectText`). Each call takes a local path or an `ImageSource`, pre-validates the image (JPEG/PNG, 5 MB, decodable) before any AWS request, and returns a readonly verdict with `passes()`, `reasons()` and `toArray()`.
- Named config profiles per capability (`faces.passport`, `faces.avatar`, `labels.proof`, `text.default` ship), validated lazily on first use so a broken profile only breaks the calls that use it. Per-call overrides via `with(...)` named arguments, resolved defaults → profile → `with()`; every analyzer method returns a new instance.
- Nine face reasons in check order — `no_face_detected`, `multiple_faces_detected`, `sunglasses_detected`, `not_facing_camera`, `eyes_closed`, `poor_lighting`, `too_blurry`, `improper_framing`, `smiling_detected` — each with a plain-language message. `validate()` throws `InvalidPhoto` for the first failing reason; `analyze()` returns the verdict instead.
- Label verdicts with whole-frame quality, case-insensitive `has()` / `best()` lookups, and required-any-of / forbidden rules that match parent taxonomy names. Text verdicts with LINE/WORD filtering, `expect()` comparison, and OCR normalisation switches for `0`/`O`, `1`/`I`, `8`/`B`, case and whitespace.
- One exception family under `RekognitionException`: `InvalidImage`, `InvalidPhoto`, `InvalidProfile`, `UnknownProfile`, `TransportFailed`.
- `Rekognition::fake()` for testing: `seedFaces`, `seedLabels`, `seedText` queue raw AWS-shaped responses that run through the real profiles, rules and verdict mapping; `failWith()` throws a queued exception on the next call; `assertFacesAnalyzed`, `assertLabelsAnalyzed`, `assertTextAnalyzed` (each with an optional `RecordedCall` callback) and `assertNothingAnalyzed`. No real image file is needed.
- Supported on PHP 8.3–8.5 with Laravel 12 and 13 and Pest 3–5, with 100% test coverage enforced in CI.
