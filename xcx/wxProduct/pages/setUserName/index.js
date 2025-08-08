// pages/balance/index.js
var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    type: 1,// 1美团 2饿了么
    value: '',
    image: wx.getStorageSync("settingData").nickname_image
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    this.setData({
      type: options.type - 0
    })
  },
  pingjian() {
    let settingData = wx.getStorageSync("settingData")
    if (settingData.nickname_image) {
      wx.previewImage({
        current: settingData.nickname_image,
        urls: [settingData.nickname_image],
      })
    } else {
      console.log(111)
    }
  },
  onClickLeft() {
    wx.navigateBack()
  },
  onChange(event) {
    // event.detail 为当前输入的值
    this.setData({
      value: event.detail
    })
  },
  getUser() {
    netUtil.postRequest("member/personal", {}).then(res => {
      wx.setStorageSync("userInfo", res.data)
    })
  },
  submit() {
    if (!this.data.value) {
      wx.showToast({
        title: '请输入用户名',
        icon: 'none'
      })
      return
    }
    let param = {}
    if(this.data.type == 1){
      param.meituan_name = this.data.value
    } else if (this.data.type == 2) {
      param.elem_name = this.data.value
    }
    netUtil.postRequest("member/updateMemberInfo", param).then(res => {
      wx.showToast({
        title: '提交成功',
      })
      this.getUser()
      setTimeout(() => {
        wx.navigateBack()
      }, 1000)
    })
  },
  /**
   * 生命周期函数--监听页面初次渲染完成
   */
  onReady: function () {

  },

  /**
   * 生命周期函数--监听页面显示
   */
  onShow: function () {

  },

  /**
   * 生命周期函数--监听页面隐藏
   */
  onHide: function () {

  },

  /**
   * 生命周期函数--监听页面卸载
   */
  onUnload: function () {

  },

  /**
   * 页面相关事件处理函数--监听用户下拉动作
   */
  onPullDownRefresh: function () {

  },

  /**
   * 页面上拉触底事件的处理函数
   */
  onReachBottom: function () {

  },

  /**
   * 用户点击右上角分享
   */
  onShareAppMessage: function () {

  }
})