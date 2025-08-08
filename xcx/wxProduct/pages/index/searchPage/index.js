// pages/index/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    title: '星球特惠部',
    searchValue: '',
    historyArr: [],
    proList:[],
    page: 1,
    longitude: '',
    latitude: '',
    noMore: false,
    noData: false
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    let historyArr = wx.getStorageSync('historyArr')
    let location = wx.getStorageSync('locationObj')
    if (historyArr) {
      this.setData({
        historyArr: historyArr,
        longitude: location.longitude,
        latitude: location.latitude,
      })
    }else{
      this.setData({
        historyArr: [],
        longitude: location.longitude,
        latitude: location.latitude,
      })
    }
  },
  onClickLeft() {
    wx.navigateBack()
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
    if (page == 1){
      this.setData({
        proList: []
      })
    }
    netUtil.postRequest("index/searchShop", {
      lng: this.data.longitude,
      lat: this.data.latitude,
      keyword: this.data.searchValue,
      page: page,
      pcount: 10
    }).then(res => {
      let arr = this.data.proList
      arr.push(...res.data)
      if (res.data.length < 10) {
        this.setData({
          noMore: true
        })
      }
      console.log(arr)
      if(page == 1 && arr.length == 0){
        this.setData({
          noData: true
        })
      }
      this.setData({
        proList: arr,
      })
    })
  },
  delHistory() {
    this.setData({
      historyArr: []
    })
    wx.setStorageSync("historyArr", [])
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
  onChange(e) {
    this.setData({
      searchValue: e.detail,
      proList: [],
      noData: false,
      noMore: false
    });
  },
  doSearch() {
    if (!this.data.searchValue){
      wx.showToast({
        title: '请输入商店名称',
        icon:'none',
      })
      return
    }
    let arr = this.data.historyArr
    let num = 0
    arr.forEach((el,i) => {
      if (el == this.data.searchValue){
        num++
      }
    })
    if (!num){
      arr.push(this.data.searchValue)
      this.setData({
        historyArr: arr
      })
      wx.setStorageSync("historyArr", arr)
    }
    this.getDataList()
  },
  setSearchValue(e){
    let item = e.currentTarget.dataset.item
    this.setData({
      searchValue: item,
    });
    this.doSearch()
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