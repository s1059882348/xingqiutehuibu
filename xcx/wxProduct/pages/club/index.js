var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({
  data: {
    statusHeight: app.globalData.statusBarHeight,
    image: wx.getStorageSync("settingData").tehuibu_image
  },
  onLoad: function() {
    
  },
  pingjian() {
    let settingData = wx.getStorageSync("settingData")
    if (settingData.tehuibu_image) {
      wx.previewImage({
        current: settingData.tehuibu_image,
        urls: [settingData.tehuibu_image],
      })
    } else {
      console.log(111)
    }
  },
  onShareAppMessage: function (res) {
    let userInfo = wx.getStorageSync("userInfo")
    let settingData = wx.getStorageSync("settingData")
    let url = '/pages/index/index'
    if (userInfo.userid){
      url = url + "?user_id=" + userInfo.userid
    }
    if (res.from === 'button') {
      console.log(res.target)
    }
    return {
      title: settingData.share_title,
      path: url,
      imageUrl: settingData.share_image,
      success: function (res) {
        console.log('成功', res)
      }
    }
  },
});