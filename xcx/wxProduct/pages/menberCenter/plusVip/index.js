// pages/index/detail/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    header: {
      title: 'PLUS会员中心',
    },
    priceLsit:[],
    user: {},
    detail: {},
    page: 1,
    noMore: false,
    total: 0,
    currentId:''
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
  showMore() {
    if(this.data.noMore){
      wx.showToast({
        title: '没有数据啦',
        icon:'none'
      })
      return
    }
    let page = this.data.page
    page++
    this.getData(page)
  },
  onClickLeft() {
    wx.navigateBack()
  },
  getData(page) {
    page = page || 1
    if(page == 1) {
      this.setData({
        priceLsit: []
      })
    }
    netUtil.postRequest("member/memberShip", {
      page: page,
      pcount: 10
    }).then(res => {
      let arr = this.data.priceLsit
      if(res.data.list.length < 10){
        this.setData({
          noMore: true
        })
      }
      arr.push(...res.data.list)
      let total = 0
      arr.forEach(el => {
        total += el.vip_amount - 0
      })
      this.setData({
        detail: res.data,
        currentId: res.data.ship_list[0].id,
        priceLsit: arr,
        page: page,
        total: total
      })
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
  getVip() {
    netUtil.postRequest("member/addVip", {
      ship_id: this.data.currentId
    }).then(res => {
      console.log(res)
      this.getPay(res.order_id)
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
        signType: 'MD5',
        paySign: res.data.paySign,
        success(res) {
          wx.showToast({
            title: '支付成功',
          })
          that.getData()
        },
        fail(res) {
          console.log(res)
          wx.showToast({
            title: '支付失败',
            icon: 'none'
          })
        }
      })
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