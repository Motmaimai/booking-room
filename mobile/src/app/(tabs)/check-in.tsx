import { Redirect } from 'expo-router';

// Nút giữa thanh tab mở thẳng màn hình đăng bài; route này chỉ giữ chỗ cho tab.
export default function CheckIn() {
  return <Redirect href="/post" />;
}
