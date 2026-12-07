import { usePage } from '@inertiajs/react';
import { Mic, Square } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

function csrf(): string {
  const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
  return decodeURIComponent(m?.[1] ?? '');
}

/**
 * Sprint 81: speak instead of typing, anywhere in the back office (it uses Ask WURK's speech-to-text, charged like a
 * voice note). Hidden where the browser can't record or Ask WURK is off.
 */
export function SpeakButton({
  onText,
  onError,
  label = 'Speak',
}: {
  onText: (text: string, language: string | null) => void;
  onError?: (message: string) => void;
  label?: string;
}) {
  const { props } = usePage<{ assistant?: { url: string } | null }>();
  const base = props.assistant?.url;
  const [recording, setRecording] = useState(false);
  const [hearing, setHearing] = useState(false);
  const recorder = useRef<MediaRecorder | null>(null);
  const [can] = useState(
    () =>
      typeof window !== 'undefined' &&
      typeof window.MediaRecorder !== 'undefined' &&
      !!navigator.mediaDevices?.getUserMedia,
  );
  if (!base || !can) return null;

  const stop = () => recorder.current?.state === 'recording' && recorder.current.stop();

  const start = async () => {
    let stream: MediaStream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch {
      onError?.(__('Allow the microphone in your browser to speak, or type instead.'));
      return;
    }
    const chunks: Blob[] = [];
    const r = new MediaRecorder(stream);
    recorder.current = r;
    r.ondataavailable = (e) => chunks.push(e.data);
    r.onstop = () => {
      stream.getTracks().forEach((t) => t.stop());
      setRecording(false);
      setHearing(true);
      const type = r.mimeType || 'audio/webm';
      const body = new FormData();
      body.append(
        'audio',
        new Blob(chunks, { type }),
        type.includes('mp4') ? 'voice.mp4' : 'voice.webm',
      );
      body.append('type', type.split(';')[0] ?? type);
      void fetch(`${base}/voice`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrf() },
        body,
      })
        .then(
          (res) =>
            res.json() as Promise<{
              text?: string;
              language?: string | null;
              message?: string | null;
            }>,
        )
        .catch(() => ({ text: '', language: null, message: null }))
        .then((heard: { text?: string; language?: string | null; message?: string | null }) => {
          setHearing(false);
          if (heard.text) onText(heard.text, heard.language ?? null);
          else onError?.(heard.message ?? __('I didn’t catch that. Please try again.'));
        });
    };
    r.start();
    setRecording(true);
    setTimeout(stop, 60000);
  };

  return (
    <Button
      type="button"
      variant={recording ? 'danger' : 'secondary'}
      aria-pressed={recording}
      loading={hearing}
      onClick={() => (recording ? stop() : void start())}
    >
      {recording ? <Square /> : <Mic />} {recording ? __('Stop') : __(label)}
    </Button>
  );
}
