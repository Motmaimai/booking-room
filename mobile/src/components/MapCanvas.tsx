import { useImperativeHandle, useRef } from 'react';
import { Linking } from 'react-native';
import { WebView } from 'react-native-webview';

import { API_URL } from '@/lib/api';

import type { MapCanvasProps } from './mapHtml';

const isOwnPage = (url: string) => url.startsWith('about:') || url.startsWith('data:') || url.replace(/\/$/, '') === API_URL;

export function MapCanvas({ html, onMessage, ref }: MapCanvasProps) {
  const view = useRef<WebView<object>>(null);
  useImperativeHandle(ref, () => ({ send: (command) => view.current?.postMessage(JSON.stringify(command)) }));

  return (
    <WebView<object>
      ref={view} source={{ html, baseUrl: API_URL }} originWhitelist={['*']} style={{ flex: 1 }} overScrollMode="never"
      onMessage={(event) => onMessage(JSON.parse(event.nativeEvent.data))}
      // Link ghi nguồn bản đồ mở bằng trình duyệt, không thay thế trang bản đồ
      onShouldStartLoadWithRequest={({ url }) => {
        if (isOwnPage(url)) return true;
        void Linking.openURL(url);
        return false;
      }}
    />
  );
}
