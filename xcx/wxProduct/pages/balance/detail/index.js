// pages/balance/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    currentDate: new Date().getTime(),
    maxDate: new Date().getTime(),
    showDate: false,
    dateValue: '',
    priceList:[]
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    this.getDataList()
  },
  getDataList() {
    let date = new Date(this.data.currentDate)
    let year = date.getFullYear()

    let month = date.getMonth() + 1
    month = month < 10 ? '0' + month : month
    let time = year + "-" + month
    this.setData({
      dateValue: year + "年" + month+"月"
    })
    netUtil.postRequest("member/finance", {
      month: time
    }).then(res => {
      this.setData({
        priceList: res.data
      })
      this.onClose()
    })
  },
  onClickLeft() {
    wx.navigateBack()
  },
  showDateFun(){
    this.setData({
      showDate: true
    })
  },
  onClose() {
    this.setData({ showDate: false });
  },
  onConfirm(event) {
    console.log(event.detail)
    this.setData({
      currentDate: event.detail
    });
    this.getDataList()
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