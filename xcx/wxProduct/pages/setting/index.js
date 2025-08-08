var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({
  data: {
    statusHeight: app.globalData.statusBarHeight,
    user: {}
  },
  onClickLeft() {
    wx.navigateBack()
  },
  onLoad(options) {
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo
    })
  },
  goSet(e) {
    let url = e.currentTarget.dataset.url
    let type = e.currentTarget.dataset.type
    if (type == 1 && this.data.user.meituan_name){
      return
    }
    if (type == 2 && this.data.user.elem_name) {
      return
    }
    wx.navigateTo({
      url: url,
    })
  },
  onShow() {
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo
    })
  }
});
