// Photos and one article for all tests. Its address is in an environment variable, which the tests get too.
const { article, photos, setParams, setUrl, stopWelcome } = require('./site');

module.exports = (config) => {
  setUrl(config.projects[0].use.baseURL);
  stopWelcome();
  setParams();
  photos('browser', ['a_first', 'b_second', 'c_third']);
  photos('browser/one', ['alone']);
  process.env.TEXT_PAGE = article(
    `Text ${Date.now()}`,
    '<p>{qrzlitegallery}Words <img class="caption" src="images/browser/a_first.jpg" title="A caption that is much longer than the photo is wide"> words'
      + ' <img src="images/browser/b_second.jpg" alt="Second"> end{/qrzlitegallery}</p>',
  );
  process.env.GALLERY_PAGE = article(
    `Browser ${Date.now()}`,
    '<p>{qrzlitegallery folder="images/browser"}</p><p>{qrzlitegallery folder="images/browser/one"}</p>'
      + '<p><img class="smartresize" src="images/browser/a_first.jpg" alt="Single" width="300"></p>',
  );
};
