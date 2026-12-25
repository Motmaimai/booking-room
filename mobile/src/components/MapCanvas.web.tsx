import { useEffect, useImperativeHandle, useRef } from 'react';

import type { MapCanvasProps } from './mapHtml';

/** Bản web (chỉ để xem trước khi phát triển): cùng trang HTML, đặt trong iframe. */
export function MapCanvas({ html, onMessage, ref }: MapCanvasProps) {
  const frame = useRef<HTMLIFrameElement>(null);
  useImperativeHandle(ref, () => ({ send: (command) => frame.current?.contentWindow?.postMessage(JSON.stringify(command), '*') }));

  useEffect(() => {
    const listen = (event: MessageEvent) => {
      if (event.source === frame.current?.contentWindow) onMessage(JSON.parse(event.data));
    };
    window.addEventListener('message', listen);
    return () => window.removeEventListener('message', listen);
  }, [onMessage]);

  return <iframe ref={frame} srcDoc={html} title="Bản đồ địa điểm check-in" style={{ border: 0, width: '100%', height: '100%' }} />;
}
