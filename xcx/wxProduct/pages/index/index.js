// pages/index/index.js
var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    header: {
      title: '星球特惠部',
    },
    refreshing: false, // 将refreshing设为true，可支持自动触发下拉刷新的场景。同样会触发refresh事件
    refreshed: false, // 将本属性设置为true，收起下拉刷新，可多次设置为true（即便原来已经是true了）
    cityName:'成都市',
    searchValue:'',
    swiperList: [],
    toolList:[],
    proList:[
      // {
      //   "id": "1",//商家id
      //   "activity_id": "2",//商家活动id
      //   "name": "霸王海鲜炒饭辅导费大幅度发达发达发达发达发达发达发达发达发达发达发动辅导费的",//商家名称
      //   "thumb": "http://www.xingqiutehuibu.com/uploadfiles/thumbnail/0/15888353656322.jpg",//商家logo图
      //   "type": "1",//1美团，2饿了么
      //   "end_time": "2020-05-10 16:12:47",//活动结束时间
      //   "juli": "1287.76km",//距离
      //   "stock": "33",//份数
      //   'vip_youhui':'10',
      // },
    ],
    page: 1,
    longitude:'',
    latitude:'',
    noMore: false
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    this.getHomeSetting()
    let that = this
    wx.getLocation({
      type: 'gcj02',
      success(res) {
        const latitude = res.latitude
        const longitude = res.longitude
        const speed = res.speed
        const accuracy = res.accuracy
        that.setData({
          longitude: res.longitude,
          latitude: res.latitude
        })
        wx.setStorageSync('locationObj', {
          longitude: res.longitude,
          latitude: res.latitude
        })
        that.getDataList()
      }, 
      fail(res) {
        console.log(res)
        that.getDataList()
      }
    })
    
    
  },
  reflashDataFun() {
    console.log(111111111111111111111)
    this.getDataList()
  },
  reflashData() {
    if(this.data.noMore){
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
    netUtil.postRequest("index/index", {
      lng: this.data.longitude,
      lat: this.data.latitude,
      page: page,
      pcount: 10
    }).then(res => {
      let arr = this.data.proList
      arr.push(...res.shop)
      if (res.shop.length < 10){
        this.setData({
          noMore: true
        })
      }
      wx.setStorageSync('toolList', res.category)
      console.log(arr)
      this.setData({
        swiperList: res.banner,
        cityName: res.city_name,
        proList: arr,
        toolList: res.category,
        page: page
      })
      setTimeout(() => {
        this.setData({
          refreshed: true
        })
      }, 800)
    })
  },
  getHomeSetting(){
    netUtil.postRequest("member/setting", {}).then(res => {
      wx.setStorageSync("settingData", res.data)
    })
  },
  goDetail(e) {
    let token = wx.getStorageSync('token')
    if (!token){
      wx.showToast({
        title: '请您先登录',
        icon:'none',
      })
      setTimeout(() => {
        wx.switchTab({
          url: '/pages/user/index',
        })
      },1000)
      return
    }
    let item = e.currentTarget.dataset.item
    wx.navigateTo({
      url: '/pages/index/detail/index?type=' + item.type + "&entry=1&activity_id=" + item.activity_id,
    })
  },
  goTypePage(e) {
    let item = e.currentTarget.dataset.item
    wx.navigateTo({
      url: '/pages/index/typePage/index?type=' + item.id,
    })
  },
  goSeartch() {
    wx.navigateTo({
      url: '/pages/index/searchPage/index',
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
    this.getDataList()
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