import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import api from './api';

const StoreContext = createContext(null);
export const useStore = () => useContext(StoreContext);

const EMPTY_CART = { items: [], count: 0, total: 0 };

// Trạng thái dùng chung: tài khoản, gian hàng, giỏ hàng server, cây danh mục.
export function StoreProvider({ children }) {
  const [user, setUser] = useState(null);
  const [shop, setShop] = useState(null);
  const [ready, setReady] = useState(!localStorage.getItem('token'));
  const [cart, setCartState] = useState(EMPTY_CART);
  const [cartLoaded, setCartLoaded] = useState(false);
  const setCart = useCallback((c) => {
    setCartState(c);
    setCartLoaded(true);
  }, []);
  const [categories, setCategories] = useState([]);

  const refreshMe = useCallback(async () => {
    if (!localStorage.getItem('token')) return;
    try {
      const { data } = await api.get('/me');
      setUser(data.data);
      setShop(data.shop);
    } catch {
      // 401 đã được interceptor xử lý; lỗi mạng: giữ trạng thái cũ
    } finally {
      setReady(true);
    }
  }, []);

  const refreshCart = useCallback(async () => {
    if (!localStorage.getItem('token')) return setCart(EMPTY_CART);
    try {
      const { data } = await api.get('/cart');
      setCart(data.data);
    } catch {
      setCartLoaded(true); // lỗi mạng: hiện giỏ trống thay vì treo
    }
  }, [setCart]);

  const signIn = useCallback(
    async (token) => {
      localStorage.setItem('token', token);
      await Promise.all([refreshMe(), refreshCart()]);
    },
    [refreshMe, refreshCart]
  );

  const signOut = useCallback(() => {
    localStorage.removeItem('token');
    setUser(null);
    setShop(null);
    setCart(EMPTY_CART);
  }, [setCart]);

  useEffect(() => {
    refreshMe();
    refreshCart();
    api
      .get('/categories')
      .then(({ data }) => setCategories(data.data || []))
      .catch(() => setCategories([]));

    window.addEventListener('auth:expired', signOut);
    return () => window.removeEventListener('auth:expired', signOut);
  }, [refreshMe, refreshCart, signOut]);

  const value = {
    user, setUser, shop, setShop, ready,
    isSeller: shop?.status === 'active',
    cart, cartLoaded, setCart, refreshCart,
    categories,
    signIn, signOut, refreshMe,
  };

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>;
}
