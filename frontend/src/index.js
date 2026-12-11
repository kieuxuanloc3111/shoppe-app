import React from 'react';
import ReactDOM from 'react-dom/client';
import './index.css';
import App from './App';
import { Routes, BrowserRouter, Route } from 'react-router-dom'
import Home from './Component/Home';
import Blog from './Component/Blog/Blog';
import Blog_detail from './Component/Blog/Blog_detail';
import Login from './Component/Member/Login';
import Register from './Component/Member/Register';
import UpdateUser from './Component/Member/UpdateUser';
import AddProduct from './Component/Member/AddProduct';
import MyProduct from './Component/Member/MyProduct';
import EditProduct from './Component/Member/EditProduct';
import ProductDetail from './Component/ProductDetail';
import Cart from './Component/Cart';
import Checkout from './Component/Checkout';
import Search from './Component/Search';
import ForgotPassword from './Component/Member/ForgotPassword';
import ResetPassword from './Component/Member/ResetPassword';

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(
  <React.StrictMode>
    <BrowserRouter>
      <App>
        <Routes>
          <Route path='/home' element={<Home/>} />
          <Route path='/blog' element={<Blog/>} />
          <Route path="/blog_detail/:id" element={<Blog_detail/>} />
          <Route path="/login" element={<Login/>} />
          <Route path="/register" element={<Register/>} />
          <Route path="/account/update" element={<UpdateUser/>} />
          <Route path="/account/product/add" element={<AddProduct/>} />
          <Route path="/account/product/list" element={<MyProduct/>} />
          <Route path="/account/product/edit/:id" element={<EditProduct />} />
          <Route path="/product/:id" element={<ProductDetail />} />
          <Route path="/cart" element={<Cart/>} />
          <Route path="/checkout" element={<Checkout/>} />
          <Route path="/search" element={<Search/>} />
          <Route path="/forgot-password" element={<ForgotPassword/>} />
          <Route path="/reset-password" element={<ResetPassword/>} />
        </Routes>
      </App>
    </BrowserRouter>
  </React.StrictMode>
);
