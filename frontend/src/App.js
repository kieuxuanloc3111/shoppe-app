import Header from "./Component/Layout/Header";
import Footer from "./Component/Layout/Footer";
import { useLocation } from 'react-router-dom';
import MenuAcc from './Component/Layout/MenuAcc';
import { CartProvider } from "./Context/CartContext";

function App(props) {
  const path = useLocation().pathname;

  return (
    <CartProvider>
      <Header />

      <section>
        <div className="container">
          <div className="row">
            {path.startsWith("/account") && <MenuAcc />}
            {props.children}
          </div>
        </div>
      </section>

      <Footer />
    </CartProvider>
  );
}

export default App;
