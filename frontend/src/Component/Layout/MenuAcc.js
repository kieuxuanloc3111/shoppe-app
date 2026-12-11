import React from 'react'
import { Link } from "react-router-dom";

const MenuAcc = () => {
  return (
    <div className="col-sm-3">
      <div className="left-sidebar">
        <h2>Account</h2>
        <div className="panel-group category-products">
          <div className="panel panel-default">
            <div className="panel-heading">
              <h4 className="panel-title"><Link to="/account/update">Account</Link></h4>
            </div>
          </div>
          <div className="panel panel-default">
            <div className="panel-heading">
              <h4 className="panel-title"><Link to="/account/product/add">Add product</Link></h4>
            </div>
          </div>
          <div className="panel panel-default">
            <div className="panel-heading">
              <h4 className="panel-title"><Link to="/account/product/list">My product</Link></h4>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default MenuAcc
