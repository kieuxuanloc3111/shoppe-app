
import React from "react";

const ListComment2 = ({ comments = [], onReply }) => {

  if (!Array.isArray(comments)) comments = [];

  // comment cha
  const parents = comments.filter(c => !c.parent_id);

  // comment con
  const children = comments.filter(c => c.parent_id);

  return (
    <div className="response-area">
      <h2>{comments.length} Comments</h2>

      <ul className="media-list">

        {parents.map(parent => (

          <div key={parent.id}>

            {/* comment cha */}
            <li className="media">

              <span className="pull-left">
                <img
                  className="media-object"
                  src={`http://127.0.0.1:8000/${parent.user_avatar}`}
                  alt=""
                  style={{
                    width:60,
                    height:60,
                    objectFit:"cover",
                    borderRadius:5
                  }}
                />
              </span>

              <div className="media-body">

                <ul className="sinlge-post-meta">
                  <li><i className="fa fa-user" /> {parent.user_name}</li>
                  <li><i className="fa fa-clock-o" /> {parent.created_at}</li>
                </ul>

                <p>{parent.content}</p>

                <a
                  className="btn btn-primary"
                  onClick={() => onReply(parent)}
                  style={{cursor:"pointer"}}
                >
                  <i className="fa fa-reply" /> Reply
                </a>

              </div>

            </li>


            {/* comment con */}
            {children
              .filter(child => child.parent_id === parent.id)
              .map(child => (

                <li className="media second-media" key={child.id}>

                  <span className="pull-left">
                    <img
                      className="media-object"
                      src={`http://127.0.0.1:8000/${child.user_avatar}`}
                      alt=""
                      style={{
                        width:60,
                        height:60,
                        objectFit:"cover",
                        borderRadius:5
                      }}
                    />
                  </span>

                  <div className="media-body">

                    <ul className="sinlge-post-meta">
                      <li><i className="fa fa-user" /> {child.user_name}</li>
                      <li><i className="fa fa-clock-o" /> {child.created_at}</li>
                    </ul>

                    <p>{child.content}</p>

                    <a
                      className="btn btn-primary"
                      onClick={() => onReply(child)}
                      style={{cursor:"pointer"}}
                    >
                      <i className="fa fa-reply" /> Reply
                    </a>

                  </div>

                </li>

              ))}

          </div>

        ))}

      </ul>
    </div>
  );
};

export default ListComment2;