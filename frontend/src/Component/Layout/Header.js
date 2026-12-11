import React, { useState, useEffect, useContext } from "react";
import { Link, useNavigate } from "react-router-dom";
import { CartContext } from "../../Context/CartContext";

const Header = () => {
  const navigate = useNavigate();
  const { cartCount } = useContext(CartContext);

  const [isLogin, setIsLogin] = useState(false);
  const [kw, setKw] = useState("");

  const doSearch = (e) => {
    e.preventDefault();
    if (kw.trim()) navigate(`/search?keyword=${encodeURIComponent(kw.trim())}`);
  };

  useEffect(() => {
    const checkLogin = () => setIsLogin(!!localStorage.getItem("token"));

    checkLogin();
    window.addEventListener("login", checkLogin);
    window.addEventListener("logout", checkLogin);

    return () => {
      window.removeEventListener("login", checkLogin);
      window.removeEventListener("logout", checkLogin);
    };
  }, []);

  const handleLogout = () => {
    localStorage.clear();
    window.dispatchEvent(new Event("logout"));
    navigate("/login");
  };

  return (
    <header id="header">
      <div className="header-middle">
        <div className="container">
          <div className="row">
            <div className="col-md-4 clearfix">
              <div className="logo pull-left">
                <Link to="/home"><h2 style={{ margin: 0, color: "#FE980F" }}>Shoppe</h2></Link>
              </div>
            </div>

            <div className="col-md-8 clearfix">
              <div className="shop-menu clearfix pull-right">
                <ul className="nav navbar-nav">
                  {isLogin ? (
                    <>
                      <li>
                        <Link to="/account/update"><i className="fa fa-user"></i> Account</Link>
                      </li>
                      <li>
                        <button
                          onClick={handleLogout}
                          style={{ background: "none", border: "none", padding: 0, color: "#337ab7", cursor: "pointer" }}
                        >
                          <i className="fa fa-lock"></i> Logout
                        </button>
                      </li>
                    </>
                  ) : (
                    <li>
                      <Link to="/login"><i className="fa fa-lock"></i> Login</Link>
                    </li>
                  )}

                  <li>
                    <Link to="/checkout"><i className="fa fa-crosshairs"></i> Checkout</Link>
                  </li>

                  <li>
                    <Link to="/cart">
                      <i className="fa fa-shopping-cart"></i> Cart{" "}
                      <span className="cart-count" style={{ fontWeight: "bold", color: "#FE980F" }}>
                        ({cartCount})
                      </span>
                    </Link>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="header-bottom">
        <div className="container">
          <div className="row">
            <div className="col-sm-9">
              <div className="mainmenu pull-left">
                <ul className="nav navbar-nav">
                  <li><Link to="/home">Home</Link></li>
                  <li><Link to="/search">Products</Link></li>
                  <li><Link to="/blog">Blog</Link></li>
                </ul>
              </div>
            </div>

            <div className="col-sm-3">
              <div className="search_box pull-right">
                <form onSubmit={doSearch}>
                  <input
                    type="text"
                    placeholder="Search"
                    value={kw}
                    onChange={(e) => setKw(e.target.value)}
                  />
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </header>
  );
};

export default Header;
