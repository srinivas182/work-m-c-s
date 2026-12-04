# Sprint 75 — AI health, speaking to the chat, every South African language (4 Dec 2026)

**AI models work, and HQ can prove it**
- Newer Claude models (Sonnet and Opus 4.6 and later, the 5 family, Fable, Mythos) think before answering, and the
  thinking counts toward `max_tokens`. With WURK's short limits (a 300-token welcome, an 800-token reply) answers
  could come back cut off or empty. `AnthropicDriver` now gives them low thinking effort (`output_config.effort`) and
  room for their thinking (at least 4,096 tokens; a ceiling, not a cost). A model that refuses an effort level is asked
  again without one. Claude 4.5 and older get what they were given.
- WURK never sent `temperature`, which those models refuse with HTTP 400. That was the cause of RightAlly's outage on
  3 December; WURK never had it.
- HQ → WURK AI → **Is every AI feature working?**: "Test all AI features" sends one tiny request to each feature's
  main model (each model once; no business's data, no credits), green or red with the provider's reason. Below it,
  **Why AI calls failed (last 7 days)**: the most common reasons, by provider and model.

**Languages: every written official language of South Africa, on by default**
- New: Sepedi (`nso`), Setswana (`tn`), Xitsonga (`ts`), siSwati (`ss`), Tshivenda (`ve`), isiNdebele (`nr`), alongside
  English, isiZulu, isiXhosa, Afrikaans and Sesotho (and Swahili, French, Portuguese).
- In WURK's own languages (Admin → Languages: on unless HQ switches one off; shown as "preview" until translations
  are reviewed) and in every business's AI receptionist. A business whose saved list had every language there was
  before this sprint gets the new ones; one that narrowed its list keeps it.
- Three-letter codes (`nso`) are read correctly from the browser's languages and from speech-to-text.

**The website chat (businesses' sites and wurkafrica.com)**
- **Which language?** first: each language in its own words, the browser's language first. The choice is sent with
  every message (stored on the conversation). The assistant replies in it and switches if the customer writes in
  another. A header button changes it.
- **Speak instead of typing**: the mic records up to a minute (MediaRecorder; webm or mp4). It's sent to
  `/chat/voice` (or `/_sales/voice`) for speech to text and comes back as words. Clear words are sent straight away;
  unclear ones are put in the box to check first. On a business's site it's charged like a WhatsApp voice note and
  refunded if nothing was heard; WURK pays on its own site. The recording is never stored.
- **Tap to choose**: free times, services, classes and products the assistant looked up appear as buttons (the same
  `choices` WhatsApp shows). Tapping "10:00 · Monday" sends it.
- **Read replies aloud** (🔊), offered only when the device has a voice for the chosen language.
