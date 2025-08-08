let shareUrl = ''
let homeTabUrls = [

]
// 设置sharUrl
function setupShareUrl(url) {
  shareUrl = decodeURIComponent(url)
  console.log('setupShareUrl', shareUrl)
}
// 进行跳转
function jumpShareUrl() {
  let url = shareUrl
  if(!url || url.length == 0) {
    console.log('share url 不存在')
  } else {
    clearShareUrl()
    console.log('jumpShareUrl', url)
    wx.reLaunch({
      url: url
    })
  }
}
// 判断 shareUrl 是否存在
function checkShareUrl() {
  if(shareUrl && shareUrl.length > 0) {
    console.log('checkShareUrl', true)
    return true
  } else {
    console.log('checkShareUrl', false)
    return false
  }
}
// 清除shareUrl
function clearShareUrl() {
  console.log('clearShareUrl')
  shareUrl = ''
}

module.exports = {
  setupShareUrl: setupShareUrl,
  jumpShareUrl: jumpShareUrl,
  clearShareUrl: clearShareUrl,
  checkShareUrl: checkShareUrl
}