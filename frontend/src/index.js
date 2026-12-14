import React from 'react';
import ReactDOM from 'react-dom/client';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import './styles/app.css';
import { StoreProvider } from './store';
import Layout, { RequireAuth } from './components/Layout';
import Home from './pages/Home';
import Search from './pages/Search';
import Product from './pages/Product';
import Shop from './pages/Shop';
import Cart from './pages/Cart';
import Checkout from './pages/Checkout';
import VnpayReturn from './pages/VnpayReturn';
import Orders, { OrderDetail } from './pages/Orders';
import { Account, ForgotPassword, Login, Register, ResetPassword } from './pages/Auth';
import { OpenShop, SellerLayout, SellerOrders, SellerProducts, SellerShop } from './pages/seller/Seller';
import ProductForm from './pages/seller/ProductForm';
import Blog, { BlogDetail } from './pages/Blog';
import NotFound from './pages/NotFound';

const auth = (el) => <RequireAuth>{el}</RequireAuth>;

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <BrowserRouter>
      <StoreProvider>
        <Routes>
          <Route element={<Layout />}>
            <Route index element={<Home />} />
            <Route path="search" element={<Search />} />
            <Route path="product/:id" element={<Product />} />
            <Route path="shop/:slug" element={<Shop />} />
            <Route path="blog" element={<Blog />} />
            <Route path="blog/:id" element={<BlogDetail />} />

            <Route path="login" element={<Login />} />
            <Route path="register" element={<Register />} />
            <Route path="forgot-password" element={<ForgotPassword />} />
            <Route path="reset-password" element={<ResetPassword />} />
            <Route path="account" element={auth(<Account />)} />

            <Route path="cart" element={auth(<Cart />)} />
            <Route path="checkout" element={auth(<Checkout />)} />
            <Route path="payment/vnpay-return" element={<VnpayReturn />} />
            <Route path="orders" element={auth(<Orders />)} />
            <Route path="orders/:id" element={auth(<OrderDetail />)} />

            <Route path="seller/open" element={auth(<OpenShop />)} />
            <Route path="seller" element={auth(<SellerLayout />)}>
              <Route index element={<Navigate to="products" replace />} />
              <Route path="products" element={<SellerProducts />} />
              <Route path="products/new" element={<ProductForm />} />
              <Route path="products/:id/edit" element={<ProductForm />} />
              <Route path="orders" element={<SellerOrders />} />
              <Route path="shop" element={<SellerShop />} />
            </Route>

            <Route path="*" element={<NotFound />} />
          </Route>
        </Routes>
      </StoreProvider>
    </BrowserRouter>
  </React.StrictMode>
);
