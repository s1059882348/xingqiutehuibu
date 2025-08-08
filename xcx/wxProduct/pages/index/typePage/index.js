// pages/index/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    title: '全部',
    currentType: 0,
    toolList:[],
    proList:[],
    page: 1,
    longitude: '',
    latitude: '',
    noMore: false
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    console.log(options)
    let toolList = wx.getStorageSync("toolList")
    let location = wx.getStorageSync('locationObj')
    let name =''
    toolList.forEach((el, i)=>{
      if (el.id == options.type){
        name = el.name
      }
    })
    this.setData({
      currentType: options.type,
      toolList: toolList,
      title: name,
      longitude: location.longitude,
      latitude: location.latitude,
    })
    this.getDataList()

  },
  reflashData() {
    if (this.data.noMore) {
      return
    }
    let page = this.data.page
    page++
    this.getDataList(page)
  },
  getDataList(page) {
    page = page || 1
    if (page == 1) {
      this.setData({
        proList: []
      })
    }
    netUtil.postRequest("index/getShopList", {
      lng: this.data.longitude,
      lat: this.data.latitude,
      page: page,
      pcount: 10,
      cateid: this.data.currentType
    }).then(res => {
      let arr = this.data.proList
      arr.push(...res.data)
      if (res.data.length < 10) {
        this.setData({
          noMore: true
        })
      }
      this.setData({
        proList: arr,
      })
    })
  },
  onClickLeft() {
    wx.navigateBack()
  },
  goDetail(e) {
    let token = wx.getStorageSync('token')
    if (!token) {
      wx.showToast({
        title: '请您先登录',
        icon: 'none',
      })
      setTimeout(() => {
        wx.switchTab({
          url: '/pages/user/index',
        })
      }, 1000)
      return
    }
    let item = e.currentTarget.dataset.item
    wx.navigateTo({
      url: '/pages/index/detail/index?type=' + item.type + "&entry=1&activity_id=" + item.activity_id,
    })
  },
  changeType(e){
    let item = e.currentTarget.dataset.item
    this.setData({
      currentType: item.id,
      title: item.name,
      noMore: false
    })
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