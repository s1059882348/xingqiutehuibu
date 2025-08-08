// pages/index/detail/index.js
var netUtil = require("../../utils/netUtil.js");
var md5 = require("../../utils/md5.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    header: {
      title: '会员中心',
    },
    user: {},
    detail:{},
    currentId: "",
    image: wx.getStorageSync("settingData").member_ship_image
  },
  pingjian() {
    let settingData = wx.getStorageSync("settingData")
    if (settingData.member_ship_image) {
      wx.previewImage({
        current: settingData.member_ship_image,
        urls: [settingData.member_ship_image],
      })
    } else {
      console.log(111)
    }
  },
  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    console.log(options)
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo
    })
    this.getData()
  },
  chooseVip(e) {
    let item = e.currentTarget.dataset.item
    this.setData({
      currentId: item.id,
    })
  },
  getData(){
    netUtil.postRequest("member/memberShip", {}).then(res => {
      console.log(res)
      this.setData({
        detail: res.data,
        currentId: res.data.ship_list[0].id
      })
    })
  },
  getVip() {
    netUtil.postRequest("member/addVip", {
      ship_id: this.data.currentId
    }).then(res => {
      console.log(res)
      this.getPay(res.order_id)
    })
    
  },
  getUser() {
    netUtil.postRequest("member/personal", {}).then(res => {
      wx.setStorageSync("userInfo", res.data)
      this.setData({
        user: res.data,
      })
    })
  },
  getPay(order_id) {
    let that = this
    netUtil.postRequest("member/pay", {
      payment_type: 'wechat',
      order_id: order_id
    }).then(res => {
      console.log(res)
      wx.requestPayment({
        timeStamp: res.data.timeStamp + '',
        nonceStr: res.data.nonceStr,
        package: res.data.package,
        signType: res.data.signType,
        paySign: res.data.paySign,
        success(res) {
          wx.showToast({
            title: '支付成功',
          })
          that.getUser()
          setTimeout(() => {
            wx.redirectTo({
              url: '/pages/menberCenter/plusVip/index',
            })
          },1000)
        },
        fail(res) {
          console.log(res)
          wx.showToast({
            title: '支付失败',
            icon:'none'
          })
        }
      })
    })
  },
  onClickLeft() {
    wx.navigateBack()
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